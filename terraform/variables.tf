variable "aws_region" {
  default = "ap-southeast-1"
}

variable "project_name" {
  default = "ccs6344-student-info"
}

variable "vpc_cidr" {
  default = "10.0.0.0/16"
}

variable "azs" {
  default = ["ap-southeast-1a", "ap-southeast-1b"]
}

variable "public_subnet_cidrs" {
  default = ["10.0.1.0/24", "10.0.2.0/24"]
}

variable "app_subnet_cidrs" {
  default = ["10.0.11.0/24", "10.0.12.0/24"]
}

variable "db_subnet_cidrs" {
  default = ["10.0.21.0/24", "10.0.22.0/24"]
}

variable "instance_type" {
  default = "t3.micro"
}

variable "db_instance_class" {
  default = "db.t3.micro"
}

variable "db_name" {
  default = "studentdb"
}

variable "db_username" {
  default = "admin"
}

variable "db_password" {
  description = "RDS master password (set in terraform.tfvars, do NOT commit)"
  type        = string
  sensitive   = true
}

variable "asg_min_size" {
  default = 1
}

variable "asg_max_size" {
  default = 2
}

variable "asg_desired_capacity" {
  default = 1
}
