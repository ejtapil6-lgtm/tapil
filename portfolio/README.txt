PORTFOLIO SYSTEM - SETUP (XAMPP)
1. Install XAMPP, then start Apache and MySQL.
2. Extract this zip and copy the "portfolio" folder to C:\xampp\htdocs\
3. Open http://localhost/phpmyadmin, click Import, choose database.sql, then Go.
4. Open http://localhost/portfolio/admin.php and create your admin account.
5. Fill in your Profile, then add projects, education, skills, experience and certificates.
6. View the site at http://localhost/portfolio/

Large uploads: in php.ini set upload_max_filesize=10M and post_max_size=25M, then restart Apache.

PUTTING IT ONLINE
- Upload the folder to PHP + MySQL hosting.
- Export your local database (including your account) and import it on the host.
  If your host already gives you a database, delete the CREATE DATABASE and USE lines first.
- Edit the database name, user and password in config.php, and use HTTPS.
