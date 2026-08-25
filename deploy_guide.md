# DMU Online Grade Management System (DMU-OGMS) - Official Production & Sales Guide

**System Name**: Debre Markos University Online Grade Management & Viewing System  
**Developed For**: Debre Markos University (DMU) — Main Campus, Tena Campus, Burie Campus, Bichena Campus  
**Tech Stack**: PHP 8+, MySQL 8+, HTML5, CSS3, JavaScript, XAMPP / Apache / Nginx  

---

## 🎯 Value Proposition for Selling to DMU Leadership

1. **Solves a Critical Real-World University Problem**:
   - DMU students previously lacked an online grade viewing portal (unlike Bahir Dar University). DMU-OGMS allows all students (Regular, Extension, Summer) across all 4 campuses to view and print official grade reports online anytime.
2. **1-to-1 Authentic DMU Paper Document Digitalization**:
   - Replicates the exact physical paper grade report used by the DMU Registrar (including course credit breakdowns, previous/semester/cumulative ANG calculations, official remarks like *Promoted*, registrar recorder signature line, and official seal watermark).
3. **Enterprise Grade Immutability & Anti-Tampering**:
   - Multi-stage locking state machine (**Draft** $\rightarrow$ **Submitted to HoD** $\rightarrow$ **Approved by HoD** $\rightarrow$ **Sealed & Locked by Registrar**).
   - Once sealed by the Registrar, grades become **100% immutable**.
   - Student Privacy Guard: Prevents URL parameter tampering or cross-student grade inspection.
4. **Complete Administrative Efficiency**:
   - Eliminates manual paper recording errors, printing delays, and long lines at the registrar office.

---

## 🚀 Step-by-Step Production Deployment Guide

### Option 1: Deploying on DMU On-Premise Windows Server (XAMPP Enterprise)
1. Install **XAMPP** (or IIS PHP + MySQL) on the server machine.
2. Copy the project folder into `C:\xampp\htdocs\DMU Online Grade Management System\`.
3. Start **Apache** and **MySQL** services.
4. Access `http://<SERVER_IP>/DMU%20Online%20Grade%20Management%20System/database/setup.php` to initialize the database `dmu_grade_db`.
5. Point DMU domain/subdomain (e.g., `grade.dmu.edu.et`) to the project directory.

### Option 2: Deploying on DMU Linux Server (Ubuntu / CentOS + Nginx or Apache)
1. Upload all project files to `/var/www/dmu_grade/`.
2. Create database `dmu_grade_db` in MySQL / MariaDB and import `database/schema.sql`.
3. Configure `config/database.php` with production DB credentials.
4. Set folder permissions:
   `chmod -R 755 /var/www/dmu_grade/`
5. Enable SSL (HTTPS) certificate via Let's Encrypt / Certbot:
   `sudo certbot --nginx -d grade.dmu.edu.et`

---

## 🔐 Default Demo Accounts for Pitch Demonstrations

| User Role | Username | Password | Key Capability Shown |
| :--- | :--- | :--- | :--- |
| **Student** | `student_abebe` | `123456` | Student grade dashboard & official paper report printing |
| **Instructor** | `inst_kebede` | `123456` | Live score calculator & roster submission to HoD |
| **Department Head** | `hod_seng` | `123456` | Course assignment & grade roster approval |
| **Registrar Staff** | `registrar_main` | `123456` | Final grade locking, status assignment (*Promoted*), & report generation |
| **Super Admin** | `admin` | `123456` | Campus/Dept catalog management & Security Audit Logs |

---

## 💾 System Backup & Maintenance

- Super Admin or Registrar can download complete SQL backups anytime from the panel:
  `http://<SERVER_IP>/DMU%20Online%20Grade%20Management%20System/admin/backup_db.php`
