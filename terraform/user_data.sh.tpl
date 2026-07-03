#!/bin/bash
set -e
dnf update -y
dnf install -y httpd php php-mysqlnd mariadb105 awscli

systemctl enable httpd
systemctl start httpd

# ---- Fetch DB password from Secrets Manager at boot (never passed as
# plaintext into user_data/Terraform state - only the ARN is) ----
DB_PASS=$(aws secretsmanager get-secret-value \
  --secret-id "${secret_arn}" \
  --region "${aws_region}" \
  --query SecretString \
  --output text)

# ---- config.php: generated at boot. Password comes from Secrets
# Manager retrieval above via a placeholder + sed substitution, so it
# never appears as a literal Terraform-interpolated value. ----
cat > /var/www/html/config.php << 'PHP'
<?php
$DB_HOST = "${db_host}";
$DB_NAME = "${db_name}";
$DB_USER = "${db_user}";
$DB_PASS = "__DB_PASS_PLACEHOLDER__";

function get_db() {
    global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}
?>
PHP

sed -i "s|__DB_PASS_PLACEHOLDER__|$DB_PASS|" /var/www/html/config.php

# ---- Pull the real application code from S3 (source-controlled in
# GitHub under app/, uploaded to S3 automatically by Terraform) ----
aws s3 cp "s3://${app_bucket}/app/index.php" /var/www/html/index.php

# ---- Create table once RDS is reachable ----
for i in $(seq 1 10); do
    mysql -h "${db_host}" -u "${db_user}" -p"$DB_PASS" "${db_name}" -e "SELECT 1" && break
    echo "Waiting for RDS to be reachable... attempt $i"
    sleep 15
done

mysql -h "${db_host}" -u "${db_user}" -p"$DB_PASS" "${db_name}" << SQL
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    course VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
SQL

chown -R apache:apache /var/www/html
systemctl restart httpd
