# Secure Migration of a Traditional Application to AWS

A student information management system, originally a monolithic
on-premises LAMP application, migrated to a secure, highly available
AWS architecture using Infrastructure as Code.

This project was built as part of CCS6344 (Database & Cloud Security)
at Multimedia University, demonstrating a full migration lifecycle:
legacy risk assessment, secure architecture design, IaC implementation,
and security validation testing.

## Overview

The application is a full CRUD student records manager (add, view,
edit, delete) served over HTTPS from a secure, multi-tier AWS
environment with no direct internet exposure for the application or
database layers.

## Repo structure

```
├── app/                    # Application source code
│   ├── index.php           # Main page — list/add students
│   ├── edit.php             # Edit an existing student record
│   ├── delete.php           # Delete a student record
│   └── config.php.example  # Interface reference only — the real
│                            # config.php is generated at instance boot
│                            # with credentials fetched from Secrets
│                            # Manager, and is never committed
└── terraform/               # Infrastructure as Code (Terraform)
    └── *.tf
```

Application code and infrastructure code are kept as separate,
independently deployable concerns — the EC2 boot process pulls the
application files from S3 and retrieves database credentials from
Secrets Manager at runtime, rather than baking either into the
instance image or the IaC itself.

## Architecture

- **VPC** across 2 Availability Zones (ap-southeast-1)
- **Public subnets**: Application Load Balancer + NAT Gateway
- **Private application subnets**: EC2 instances in an Auto Scaling
  Group — no public IPs, no SSH access (Systems Manager Session
  Manager only)
- **Private database subnets**: RDS MySQL, Multi-AZ, fully isolated
  with no internet route
- **ALB**: HTTP→HTTPS redirect, TLS termination (ACM-managed certificate)
- **WAF**: attached to the ALB — AWS Managed Common Rule Set + SQL
  Injection Rule Set
- **Secrets Manager**: RDS credentials stored and encrypted; retrieved
  by EC2 at boot via its IAM role — never passed as plaintext
- **CloudTrail**: multi-region, log file validation enabled, encrypted
  log destination
- **KMS**: customer-managed key encrypts RDS storage, EBS volumes, S3
  buckets, and the Secrets Manager secret
- **IAM**: EC2 instance role scoped to least privilege — Systems
  Manager, read-only on the application assets bucket, and read-only on
  the one database secret it needs (with the corresponding KMS decrypt
  permission)

## Prerequisites

- Terraform >= 1.5
- AWS CLI, configured (`aws sts get-caller-identity` should succeed)
- An AWS account with access to the `ap-southeast-1` region

## Deployment

```bash
cd terraform
cp terraform.tfvars.example terraform.tfvars
# edit terraform.tfvars and set a real db_password

terraform init
terraform plan
terraform apply
```

Deployment takes roughly 10–15 minutes (RDS Multi-AZ provisioning is
the slowest step). Once complete:

```bash
terraform output app_url
```

Open the printed URL. Depending on the certificate used, your browser
may show a security warning — proceed past it to reach the application.

## Security validation

**Port scan** (external machine, not the AWS console):
```bash
nmap -Pn $(terraform output -raw alb_dns_name)
```
Only ports 80 and 443 should be reachable.

**WAF SQL injection test**:
```bash
curl -k "https://$(terraform output -raw alb_dns_name)/index.php?id=1' OR '1'='1"
```
A blocked request returns HTTP 403 from WAF rather than reaching the
application.

**CloudTrail**: AWS Console → CloudTrail → Event history — review
logged management events (e.g. `RunInstances`, `CreateDBInstance`).

**Encryption verification**:
- RDS Console → instance → confirm encryption is enabled
- S3 Console → each bucket → Properties → confirm default encryption
  uses the customer-managed KMS key
- Secrets Manager Console → secret → confirm it is encrypted with the
  same KMS key

## Instance access (no SSH required)

```bash
aws ssm start-session --target <instance-id>
```

## Teardown

```bash
terraform destroy
```

RDS and the NAT Gateway incur ongoing cost while running — destroy the
stack when it's no longer needed.

## Design notes / trade-offs

- A single NAT Gateway (rather than one per AZ) is used to reduce cost
  while retaining outbound connectivity for the application tier.
- RDS is deployed Multi-AZ for availability, at roughly double the
  cost of a Single-AZ instance.
- TLS is terminated at the ALB using an ACM-managed certificate,
  keeping traffic encrypted in transit between clients and the
  application.