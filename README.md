# Walton Centre Patient Form

Simple PHP + MSSQL project for The Walton Centre NHS Foundation Trust.

## Setup
1. Copy `config/sample.env` → `config/.env`
2. Edit your SQL Server credentials.
3. Ensure PHP `sqlsrv` extension is enabled.
4. Test connection: open `/public/test-db.php` in browser.
5. IIS site root → `/public`


## Walton Centre Patient Form System

A lightweight PHP + MSSQL web application designed for the **Neuromodulation Department at The Walton Centre**.  
It enables patients to submit pain-related questionnaires and allows clinicians/admins to view, edit, and manage those submissions securely and efficiently.



Walton Centre Patient Form System

A lightweight PHP + MSSQL web application designed for the **Neuromodulation Department at The Walton Centre**.  
It enables patients to submit pain-related questionnaires and allows clinicians/admins to view, edit, and manage those submissions securely and efficiently.


Overview

This project was developed as part of a coding challenge and system demonstration for secure form handling, SQL Server integration, and administrative management — all implemented in **plain PHP (no framework)** using:

 **PHP 8.2+**
 **Microsoft SQL Server (MSSQL)**
 **jQuery 3.7+**
 **Bootstrap 5.3**
 **IIS 10 (Windows local server)**



Features

## Patient Interface
- Simple **Brief Pain Inventory** form.  
- Auto-calculates **Age** from DOB.  
- Auto-sums **Q2–Q12** for total score.  
- AJAX-based submission to `/api/form-create.php`.  
- Graceful error handling and duplicate protection.

## Admin Interface
- Clean Bootstrap 5 dashboard (`/admin.php`).  
- Fetches data from `/api/form-list.php` (via stored procedures).  
- Search, sort, and count functionality.  
- Edit and delete records via modals.  
- Full CORS-safe JSON APIs with unified response format.




## Features

## Patient Interface
- Simple **Brief Pain Inventory** form.  
- Auto-calculates **Age** from DOB.  
- Auto-sums **Q2–Q12** for total score.  
- AJAX-based submission to `/api/form-create.php`.  
- Graceful error handling and duplicate protection.

## Admin Interface
- Clean Bootstrap 5 dashboard (`/admin.php`).  
- Fetches data from `/api/form-list.php` (via stored procedures).  
- Search, sort, and count functionality.  
- Edit and delete records via modals.  
- Full CORS-safe JSON APIs with unified response format.


## Database Setup

1. Create a SQL Server database, e.g. `WaltonNeuromodDB`.
2. Execute all scripts in the `/Database` folder in order.
3. Ensure the stored procedures exist:
   - `dbo.spForm_Create`
   - `dbo.spForm_Get`
   - `dbo.spForm_Update`
   - `dbo.spForm_Delete`
   - `dbo.spForm_List`
4. Confirm your database user has **EXECUTE** permission on those SPs.




## Running the App (Local IIS / XAMPP)

Copy the project folder to your web root (e.g. C:\inetpub\wwwroot\walton-centre-patient-form).

Ensure PHP 8+ and SQLSRV drivers are installed (php_sqlsrv.dll and php_pdo_sqlsrv.dll).

Visit:

Patient form: http://localhost/walton-centre-patient-form/index.php


## Front-End Highlights

app.js

Auto age/score computation.

Clean AJAX form submission.

Handles validation and success/error messages.

Admin table

Sorting by any column.

Instant search filtering.

Bootstrap modals for editing and deleting.


## Development Notes

Follows a stored-procedure-only pattern for all DB actions (no inline SQL).

Uses defensive JSON shims to avoid fatal errors if helpers are missing.

Minimal dependencies, easy to deploy on any Windows server with PHP + SQLSRV.


## Credits

Developed by Abdulfatah Abdussalam
abdussalam.abdul@gmail.com

For demonstration & assessment at The Walton Centre NHS Foundation Trust