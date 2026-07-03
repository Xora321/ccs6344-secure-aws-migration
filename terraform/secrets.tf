resource "aws_secretsmanager_secret" "db_password" {
  name                    = "${var.project_name}-db-password"
  description             = "RDS master password for ${var.project_name}, retrieved by EC2 at boot via IAM role"
  recovery_window_in_days = 0 # allows immediate deletion on terraform destroy (coursework convenience)
  kms_key_id              = aws_kms_key.app.arn

  tags = { Name = "${var.project_name}-db-secret" }
}

resource "aws_secretsmanager_secret_version" "db_password" {
  secret_id     = aws_secretsmanager_secret.db_password.id
  secret_string = var.db_password
}
