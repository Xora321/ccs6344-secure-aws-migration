resource "aws_kms_key" "app" {
  description             = "KMS key for ${var.project_name} RDS/S3 encryption at rest"
  deletion_window_in_days = 7
  enable_key_rotation     = true
  tags = { Name = "${var.project_name}-kms" }
}

resource "aws_kms_alias" "app" {
  name          = "alias/${var.project_name}"
  target_key_id = aws_kms_key.app.key_id
}
