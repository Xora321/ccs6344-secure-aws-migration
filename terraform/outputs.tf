output "app_url" {
  value       = "https://${aws_lb.app.dns_name}"
  description = "Access the app here (self-signed cert - browser will warn, click Advanced > Proceed)"
}

output "alb_dns_name" {
  value = aws_lb.app.dns_name
}

output "rds_endpoint" {
  value     = aws_db_instance.app.address
  sensitive = true
}

output "waf_web_acl_arn" {
  value = aws_wafv2_web_acl.app.arn
}

output "cloudtrail_bucket" {
  value = aws_s3_bucket.cloudtrail.id
}

output "app_assets_bucket" {
  value = aws_s3_bucket.app_assets.id
}

output "kms_key_arn" {
  value = aws_kms_key.app.arn
}
