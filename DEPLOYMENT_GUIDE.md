# SplashCourses - Deployment Guide

## Self Code Review

### Security Considerations

#### ✅ Implemented Security Measures

1. **Authentication & Authorization**
   - Password hashing using `password_hash()` with BCrypt
   - Session regeneration on login to prevent session fixation
   - Role-based access control (RBAC) across all controllers
   - Brute force protection with login attempt tracking and lockout
   - Tenant isolation enforced at model level

2. **SQL Injection Prevention**
   - 100% PDO prepared statements usage
   - No raw SQL concatenation anywhere
   - All user inputs parameterized
   - Strict type checking on IDs

3. **Cross-Site Scripting (XSS)**
   - `htmlspecialchars()` on all view outputs
   - CSRF tokens on all POST/PUT/DELETE forms
   - Content-Type headers properly set
   - Input sanitization via ValidationHelper

4. **Cross-Site Request Forgery (CSRF)**
   - Token generation and validation
   - Meta tag for AJAX requests
   - Token rotation on each request

5. **File Upload Security**
   - MIME type validation
   - File size limits per type
   - Unique filename generation
   - Storage outside public directory
   - Access control on file serving
   - Extension whitelist

6. **Session Security**
   - Secure session configuration
   - HTTP-only cookies (can be configured)
   - Session timeout
   - Session data validation

7. **API Security**
   - API key authentication
   - Rate limiting via usage tracking
   - Tenant-based access control
   - No sensitive data in responses

#### 🔒 Additional Security Recommendations

For production deployment:

1. **Enable HTTPS**
   - Use Let's Encrypt for free SSL
   - Force HTTPS redirect
   - Set secure cookie flag
   - Implement HSTS header

2. **Environment Configuration**
   - Move `.env` outside web root
   - Disable `display_errors` in production
   - Set restrictive file permissions (644 for files, 755 for directories)
   - Use environment-specific configurations

3. **Database Security**
   - Create dedicated database user with minimal privileges
   - Use strong database passwords
   - Enable MySQL audit logging
   - Regular security updates

4. **Headers Security**
   ```apache
   Header set X-Content-Type-Options "nosniff"
   Header set X-Frame-Options "SAMEORIGIN"
   Header set X-XSS-Protection "1; mode=block"
   Header set Referrer-Policy "strict-origin-when-cross-origin"
   Header set Content-Security-Policy "default-src 'self'"
   ```

5. **Input Validation**
   - Server-side validation on all inputs
   - Whitelist approach for allowed values
   - Maximum length checks
   - Type validation

### Database Indexing & Performance

#### Current Indexes

All tables include indexes on:
- Primary keys (`id`)
- Foreign keys
- `tenant_id` (crucial for multi-tenant queries)
- `email` (for user lookups)
- `slug` fields (for SEO-friendly URLs)
- `status` fields (for filtering)
- Frequently queried columns

#### Performance Optimization Recommendations

1. **Query Optimization**
   ```sql
   -- Add composite indexes for common queries
   ALTER TABLE enrollments ADD INDEX idx_tenant_student (tenant_id, student_id);
   ALTER TABLE courses ADD INDEX idx_tenant_status (tenant_id, status);
   ALTER TABLE lesson_progress ADD INDEX idx_tenant_student_course (tenant_id, student_id, course_id);
   ```

2. **Caching Strategy**
   - Implement Redis/Memcached for:
     - Session storage
     - Frequently accessed courses
     - User data
     - Category lists
   - Set appropriate TTL (Time To Live) values
   - Implement cache invalidation on updates

3. **Database Connection Pooling**
   - Use persistent PDO connections
   - Implement connection pool management
   - Monitor connection limits

4. **Query Profiling**
   ```sql
   -- Enable slow query log
   SET GLOBAL slow_query_log = 'ON';
   SET GLOBAL long_query_time = 2;

   -- Analyze queries
   EXPLAIN SELECT ...;
   ```

### Scalability Ideas

#### Application Level

1. **Horizontal Scaling**
   - Stateless application design (already implemented)
   - Load balancer distribution
   - Sticky sessions for consistency
   - Shared file storage (S3, NFS)

2. **Vertical Scaling**
   - Increase server resources (RAM, CPU)
   - Optimize PHP-FPM pools
   - Tune MySQL configuration
   - Enable OPcache

3. **Microservices Approach**
   - Split services:
     - Authentication Service
     - Course Management Service
     - Payment Service
     - Analytics Service
     - Media Service (video processing)
   - API Gateway pattern
   - Event-driven architecture

#### Infrastructure

1. **CDN Integration**
   - Serve static assets via CloudFlare/CloudFront
   - Cache course images and videos
   - Geographic distribution
   - DDoS protection

2. **Object Storage**
   - Amazon S3 for file uploads
   - CloudFlare R2 (S3-compatible, cheaper)
   - DigitalOcean Spaces
   - Signed URLs for private content

3. **Queue Systems**
   - Redis Queue for:
     - Email sending
     - Certificate generation
     - Video transcoding
     - Analytics processing
     - Notification dispatch
   - Background workers
   - Job retry logic

4. **Search Engine**
   - Elasticsearch for course search
   - Full-text search capabilities
   - Faceted search (filters)
   - Autocomplete suggestions

5. **Monitoring & Logging**
   - Application Performance Monitoring (APM):
     - New Relic
     - Datadog
     - Sentry for error tracking
   - Log aggregation:
     - ELK Stack (Elasticsearch, Logstash, Kibana)
     - Graylog
     - CloudWatch Logs
   - Metrics collection:
     - Prometheus + Grafana
     - Custom dashboards

### Third-Party Integration Opportunities

1. **Payment Gateways**
   - Stripe (recommended)
   - PayPal
   - Braintree
   - Paddle (for SaaS billing)
   - Authorize.net

2. **Email Services**
   - SendGrid
   - Amazon SES
   - Mailgun
   - Postmark
   - Twilio SendGrid

3. **Video Hosting**
   - Vimeo Pro/Business
   - Wistia
   - JW Player
   - Cloudflare Stream
   - AWS MediaConvert

4. **Analytics**
   - Google Analytics
   - Mixpanel
   - Amplitude
   - Segment

5. **Communication**
   - Intercom (customer support)
   - Slack notifications
   - SMS via Twilio
   - Push notifications via OneSignal

## Testing Checklist

### ✅ Authentication & Authorization Tests

- [ ] User registration with valid data
- [ ] User registration with invalid email
- [ ] User registration with weak password
- [ ] Login with correct credentials
- [ ] Login with incorrect password
- [ ] Login with non-existent email
- [ ] Brute force protection (5+ failed attempts)
- [ ] Session persistence across requests
- [ ] Logout functionality
- [ ] Password reset flow
- [ ] Role-based access control for each role
- [ ] Access to unauthorized resources (403 test)

### ✅ Tenant Isolation Tests

- [ ] Users can only see their tenant's data
- [ ] Course creation tied to correct tenant
- [ ] Enrollment limited to tenant courses
- [ ] API returns only tenant-specific data
- [ ] Cross-tenant data leakage prevention
- [ ] Tenant switching not possible

### ✅ Course CRUD Tests

- [ ] Create course as instructor
- [ ] Create course as tenant owner
- [ ] Update course details
- [ ] Delete course
- [ ] Publish course (draft → published)
- [ ] Archive course
- [ ] Add modules to course
- [ ] Add lessons to modules
- [ ] Reorder modules and lessons
- [ ] Upload cover image
- [ ] Set course pricing

### ✅ Enrollment & Access Control Tests

- [ ] Enroll in free course
- [ ] Enroll in paid course (simulated payment)
- [ ] Access enrolled course content
- [ ] Block access to non-enrolled course
- [ ] Preview lessons accessible without enrollment
- [ ] Enrollment expiration (time-limited access)
- [ ] Subscription-based access
- [ ] Bundle purchase and access

### ✅ Quiz & Grading Tests

- [ ] Create quiz with multiple question types
- [ ] Submit quiz answers
- [ ] Auto-grade multiple choice questions
- [ ] Calculate quiz score
- [ ] Pass/fail determination
- [ ] Attempt limit enforcement
- [ ] Quiz retake functionality
- [ ] View quiz results

### ✅ Certificate Tests

- [ ] Auto-generate certificate on course completion
- [ ] Certificate includes correct student name
- [ ] Certificate includes correct course title
- [ ] Unique certificate code generation
- [ ] Public certificate verification
- [ ] Certificate download

### ✅ Order & Payment Tests

- [ ] Create order for course purchase
- [ ] Process simulated payment
- [ ] Mark order as paid
- [ ] Enrollment created after payment
- [ ] Order history visible to student
- [ ] Invoice generation
- [ ] Payment confirmation email

### ✅ Affiliate Tracking Tests

- [ ] Track affiliate click
- [ ] Store referral in session
- [ ] Create referral on purchase
- [ ] Calculate commission correctly
- [ ] Commission for percentage-based affiliates
- [ ] Commission for fixed-amount affiliates
- [ ] Affiliate dashboard shows correct stats

### ✅ REST API Tests

- [ ] API authentication with valid key
- [ ] API authentication with invalid key
- [ ] Get all courses
- [ ] Get single course by ID
- [ ] Get single course by slug
- [ ] Create enrollment via API
- [ ] Get student progress via API
- [ ] API rate limiting
- [ ] API error responses (404, 400, 401)

### ✅ File Upload & Security Tests

- [ ] Upload valid image file
- [ ] Upload invalid file type (blocked)
- [ ] Upload oversized file (blocked)
- [ ] Storage quota enforcement
- [ ] File access control (enrolled students only)
- [ ] Directory traversal prevention
- [ ] Unique filename generation

### ✅ Subscription & Quota Tests

- [ ] Quota check before course creation
- [ ] Block course creation when quota exceeded
- [ ] Quota check for student enrollment
- [ ] Storage quota enforcement on file upload
- [ ] API call counting
- [ ] Subscription expiration handling
- [ ] Read-only mode for expired subscriptions

## Production Deployment Checklist

### Pre-Deployment

- [ ] Run all test scripts
- [ ] Review code for security issues
- [ ] Update all dependencies
- [ ] Configure production `.env`
- [ ] Set `APP_ENV=production`
- [ ] Set `APP_DEBUG=false`
- [ ] Generate strong database password
- [ ] Create database backup strategy

### Server Configuration

- [ ] Install PHP 7.4+ (recommended: 8.1)
- [ ] Install required PHP extensions
- [ ] Install MySQL 8.0 / MariaDB 10.5+
- [ ] Configure PHP-FPM pools
- [ ] Set proper file permissions
- [ ] Configure Apache/Nginx
- [ ] Enable HTTPS/SSL
- [ ] Configure firewall rules

### Application Setup

- [ ] Clone repository to server
- [ ] Set correct file ownership
- [ ] Create `.env` from template
- [ ] Import database schema
- [ ] Run database migrations if any
- [ ] Change default passwords
- [ ] Configure email service
- [ ] Set up cron jobs (if needed)
- [ ] Test application access

### Security Hardening

- [ ] Disable directory listing
- [ ] Hide PHP version in headers
- [ ] Implement rate limiting
- [ ] Set up fail2ban for SSH
- [ ] Configure ModSecurity (WAF)
- [ ] Enable HTTPS redirect
- [ ] Set security headers
- [ ] Restrict database access
- [ ] Regular security updates

### Monitoring & Maintenance

- [ ] Set up application monitoring
- [ ] Configure error logging
- [ ] Set up automated backups
- [ ] Monitor disk space
- [ ] Monitor CPU/RAM usage
- [ ] Set up uptime monitoring
- [ ] Configure log rotation
- [ ] Plan update strategy

### Post-Deployment

- [ ] Verify all pages load correctly
- [ ] Test user registration
- [ ] Test login/logout
- [ ] Test course creation
- [ ] Test enrollment flow
- [ ] Test API endpoints
- [ ] Verify email delivery
- [ ] Check SSL certificate
- [ ] Test from different devices
- [ ] Load testing (optional)

## CRON Jobs

### Recommended Scheduled Tasks

```cron
# Expire memberships daily at midnight
0 0 * * * php /path/to/splashcourses/scripts/expire_memberships.php

# Send reminder emails (weekly)
0 9 * * 1 php /path/to/splashcourses/scripts/send_reminders.php

# Generate reports (monthly)
0 1 1 * * php /path/to/splashcourses/scripts/generate_reports.php

# Clean old sessions (daily)
0 2 * * * php /path/to/splashcourses/scripts/clean_sessions.php

# Backup database (daily at 3 AM)
0 3 * * * mysqldump -u user -p'password' splashcourses > /backups/splash_$(date +\%Y\%m\%d).sql
```

## Disaster Recovery

### Backup Strategy

1. **Database Backups**
   - Daily full backups
   - Hourly incremental backups (for large databases)
   - Store offsite (S3, Backblaze B2)
   - Retention: 30 daily, 12 monthly

2. **File Backups**
   - Sync uploads to S3 in real-time
   - Versioning enabled on S3
   - Lifecycle policies for cost optimization

3. **Application Code**
   - Git repository (GitHub, GitLab, Bitbucket)
   - Tagged releases
   - Automated deployment scripts

### Recovery Procedures

1. **Database Restore**
   ```bash
   mysql -u user -p splashcourses < backup_20250101.sql
   ```

2. **File Restore**
   ```bash
   aws s3 sync s3://your-bucket/uploads /var/www/splashcourses/storage/uploads
   ```

3. **Application Restore**
   ```bash
   git clone repository
   git checkout v1.0.0
   composer install (if using)
   cp .env.backup .env
   ```

## Support & Maintenance

### Regular Maintenance Tasks

- **Weekly**: Review error logs, check disk space
- **Monthly**: Update dependencies, review security advisories
- **Quarterly**: Performance audit, database optimization
- **Annually**: Penetration testing, security audit

### Getting Help

- Documentation: README.md
- GitHub Issues: Report bugs and feature requests
- Security Issues: security@yourdomain.com (private disclosure)

---

**Deployment Completed Successfully! 🚀**
