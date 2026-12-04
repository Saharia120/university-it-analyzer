# University IT Incident & Service Log Analyzer

A Web-Based IT Operations Management System for managing university IT incidents, service requests, technician assignments, work logs, and operational reports.

## Project Overview

The **University IT Incident & Service Log Analyzer** is a web-based application designed to help university IT departments manage technical incidents and service requests through a centralized platform.

The system allows administrators, technicians, and staff/students to interact with IT support operations according to their assigned roles. It provides incident tracking, service request management, technician assignments, work log recording, status monitoring, and dashboard-based reporting.

## Key Features

- **User Authentication:** Secure login and logout functionality.
- **Role-Based Access Control:** Separate access permissions for Administrators, Technicians, and Staff/Students.
- **Incident Management:** Create, view, update, assign, and track IT incidents.
- **Service Request Management:** Submit and manage software installation and other IT service requests.
- **Technician Assignment:** Assign incidents and service requests to technicians.
- **Work Log Management:** Record technician activities, work descriptions, and time spent.
- **Status Tracking:** Monitor incident and service request progress.
- **Search & Filtering:** Search and filter incidents and service requests.
- **Status History:** Maintain records of status changes.
- **Admin Dashboard:** View operational statistics and system information.
- **Reports & Analytics:** Monitor incident statistics, service request performance, and technician workloads.
- **Department Management:** Manage university departments and related information.

## User Roles

| Role | Responsibilities |
|---|---|
| Administrator | Manage users, departments, incidents, service requests, assignments, and reports. |
| Technician | View assigned tasks, update statuses, and record work logs. |
| Staff / Student | Submit incidents and service requests and track their own submissions. |

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Web page structure |
| CSS3 | Styling and responsive interface |
| JavaScript | Client-side interactions |
| PHP | Server-side application logic |
| MySQL / MariaDB | Database management |
| Apache | Local web server |
| phpMyAdmin | Database administration |
| Chart.js | Dashboard charts and visualizations |
| XAMPP | Local development environment |

## Project Structure

```text
university_it_analyzer/
│
├── admin/
│   ├── reports.php
│   ├── users.php
│   └── departments.php
│
├── assets/
│   └── style.css
│
├── config/
│   └── database.php
│
├── includes/
│   └── header.php
│
├── add_incident_log.php
├── add_service_request_log.php
├── assign_incident.php
├── assign_service_request.php
├── create_admin.php
├── dashboard.php
├── incident_history.php
├── incidents.php
├── login.php
├── logout.php
├── search_incidents.php
├── search_service_requests.php
├── service_request_history.php
├── service_requests.php
├── test_connection.php
├── update_incident.php
├── update_service_request.php
│
├── university_it_analyzer.sql
└── README.md
```

## Installation & Setup

Follow these steps to run the project locally.

### 1. Install XAMPP

Download and install XAMPP for your operating system.

### 2. Clone or Download the Repository

Clone the repository:

```bash
git clone https://github.com/Saharia120/university-it-analyzer.git
```

Alternatively, download the repository as a ZIP file and extract it.

### 3. Move the Project Folder

Move the extracted project folder into the XAMPP `htdocs` directory.

Example:

```text
xampp/htdocs/university_it_analyzer/
```

### 4. Start XAMPP Services

Start the following services:

- Apache
- MySQL

### 5. Create the Database

1. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

2. Create a database named:

   `university_it_analyzer`

3. Select the database.
4. Import the `university_it_analyzer.sql` file.

### 6. Configure Database Connection

Open:

```text
config/database.php
```

Update the database connection settings according to your local MySQL/MariaDB configuration.

### 7. Run the Application

Open the following URL in your browser:

```text
http://localhost/university_it_analyzer/
```

Log in using an appropriately configured account.

**Note:** This project is intended for local development and academic demonstration. Configure your own database credentials and user accounts before running it.

## Database

The application uses a relational database named `university_it_analyzer`.

The database includes tables for:

- Users
- Departments
- Incidents
- Incident Categories
- Priorities
- Incident Logs
- Incident Status History
- Service Requests
- Service Request Logs
- Service Status History

Foreign key relationships are used to maintain data consistency between related records.

## Project Objectives

- Centralize university IT support operations.
- Improve incident and service request tracking.
- Organize technician assignments and workloads.
- Maintain work logs and status histories.
- Provide operational insights through dashboards and reports.
- Apply client-server development concepts using PHP and MySQL.

## Academic Project

**Project Title:** University IT Incident & Service Log Analyzer  
**Project Type:** Client-Server Development  
**Development Environment:** XAMPP  
**Database:** MySQL / MariaDB

---

**Developed as an academic project to demonstrate practical web application development, database management, server-side programming, and IT operations management.**
