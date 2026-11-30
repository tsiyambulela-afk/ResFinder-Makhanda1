
# ResFinder Makhanda

A web-based student accommodation management platform designed to simplify the process of finding, comparing and applying for student accommodation in Makhanda, South Africa.

## Project Overview

ResFinder Makhanda connects students and landlords through a centralised accommodation platform. Students can explore available accommodation, compare rental prices and amenities, manage applications and estimate their monthly living expenses.

The platform provides separate dashboards for students, landlords and administrators.

## Problem Statement

Students searching for accommodation often face challenges such as:

- Fragmented accommodation information.
- Difficulty comparing rental prices and facilities.
- Limited information about water and electricity backup.
- Difficulty identifying accommodation within their budget.
- Inefficient accommodation application processes.

## Proposed Solution

ResFinder Makhanda addresses these challenges by providing a centralised platform where students can make informed accommodation decisions and landlords can manage property listings and applications.

## Key Features

### Student Dashboard

- Register and log in securely.
- Search accommodation by property name or neighbourhood.
- Filter accommodation by price and amenities.
- Compare up to three properties.
- Save favourite properties.
- Submit accommodation applications.
- Track application status.
- Calculate monthly living expenses.
- Explore accommodation through an interactive map.

### Landlord Dashboard

- Create and edit property listings.
- Manage rental prices and room availability.
- Specify property amenities.
- View student applications.
- Accept or reject applications.
- Automatically update room availability when accepting applications.

### Administrator Dashboard

- Review property listings.
- Approve or reject accommodation listings.
- View registered users.
- Moderate accommodation information.

## Technologies Used

| Technology | Purpose |
|---|---|
| PHP 8.1+ | Server-side application development |
| MySQL / MariaDB | Relational database management |
| PDO | Database connectivity and prepared statements |
| SQL | Database queries and data manipulation |
| HTML5 | Website structure |
| CSS3 | Website styling and layout |
| JavaScript | Client-side interactivity |
| Leaflet.js | Interactive maps |
| OpenStreetMap | Map tiles |
| XAMPP | Local development environment |
| Git | Version control |
| GitHub | Source code management |

## Database Design

### Entity Relationship Diagram

![ResFinder Makhanda ERD](documentation/ERD.png)


The application uses a relational database consisting of four tables:

| Table | Purpose |
|---|---|
| users | Stores user accounts and roles |
| properties | Stores accommodation information |
| favourites | Stores properties saved by students |
| applications | Stores accommodation applications |

### Database Relationships

- One landlord can manage multiple properties.
- One student can submit multiple applications.
- One property can receive multiple applications.
- Students and properties have a many-to-many relationship through the favourites table.

Primary keys, foreign keys and unique constraints are used to maintain data integrity.

## Security Features

The application implements the following security measures:

- Password hashing and verification.
- PDO prepared statements.
- Role-based access control.
- CSRF protection.
- Session management.
- HTML output escaping.
- Input validation.
- Property ownership verification.
- Database transactions for application decisions.
- Database credentials excluded from version control.

These measures provide a security baseline for a portfolio demonstration, not a production security guarantee.

## Project Structure

```text
ResFinder-Makhanda/
|
|-- assets/
|   |-- app.js
|   |-- style.css
|
|-- database/
|   |-- resfinder.sql
|
|-- documentation/
|   |-- REQUIREMENTS.md
|   |-- TESTING.md
|
|-- .gitignore
|-- bootstrap.php
|-- config.example.php
|-- index.php
|-- README.md
|-- seed.php
```

## Installation and Setup

### Prerequisites

- XAMPP with PHP 8.1 or newer
- MySQL or MariaDB
- Git
- A web browser
- Visual Studio Code (optional)

### Step 1: Clone the Repository

Open a terminal and run:

```bash
git clone https://github.com/tsiyambulela-afk/ResFinder-Makhanda1.git ResFinder-Makhanda
```

Move the project folder into:

```text
C:\xampp\htdocs\
```

### Step 2: Start XAMPP

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### Step 3: Configure the Database

Open phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Import the following file into a fresh installation:

```text
database/resfinder.sql
```

The SQL script creates the database and its tables. Do not reimport it over an existing installation.

### Step 4: Configure the Database Connection

Copy `config.example.php` and rename the copy to:

```text
config.php
```

Update the database credentials to match your local MySQL configuration.

The configuration file is excluded from Git to protect database credentials. Never use default XAMPP credentials in a production environment.

### Step 5: Generate Demonstration Data

Open a PowerShell terminal in the project directory and run:

```powershell
& C:\xampp\php\php.exe seed.php
```

The script creates demonstration users and fictional accommodation listings.

Run the script only once on an empty database.

### Step 6: Launch the Application

Open the following URL in your browser:

```text
http://localhost/ResFinder-Makhanda/
```

Adjust the URL if your project folder or Apache port differs.

## Demonstration Accounts

| Account Type | Email |
|---|---|
| Student | student@example.test |
| Landlord | landlord@example.test |
| Administrator | admin@example.test |

Passwords are randomly generated when the seed script is executed and displayed in the terminal.

Students and landlords can also register new accounts.

All demonstration listings are fictional.

## Testing

The project includes a testing checklist covering the application's main workflows.

Testing documentation:

[View Testing Documentation](documentation/TESTING.md)

Project requirements:

[View Requirements Documentation](documentation/REQUIREMENTS.md)

The application has been run locally using XAMPP. PHP syntax checks and selected browser workflows have been completed. Full regression and security testing remain necessary.

## Current Limitations

- Property listings use graphic placeholders instead of photographs.
- Accommodation accreditation is not independently verified.
- Distances and coordinates are manually supplied.
- Maps require internet access.
- Online payments and lease management are not implemented.
- Administrators cannot suspend user accounts.
- The application is not currently hosted as a live website.

## Future Improvements

- Property image uploads.
- Accommodation viewing bookings.
- Student-landlord messaging.
- Formal accreditation verification.
- Email verification and password recovery.
- Administrative analytics dashboards.
- User account suspension.
- Audit logging and rate limiting.
- Mobile usability improvements.
- Cloud deployment and HTTPS configuration.

## Skills Demonstrated

- Full-stack web development
- Relational database design
- SQL query development
- PHP programming
- CRUD operations
- User authentication and authorisation
- Role-based access control
- Systems analysis and design
- Requirements documentation
- Software testing
- Version control using Git and GitHub

## Project Disclaimer

ResFinder Makhanda is an independent educational and portfolio project.

It is not affiliated with Rhodes University or any accommodation accreditation authority.

All seeded properties are fictional and are not available for actual rental. Platform approval does not constitute university accreditation.

The application is intended for demonstration purposes and is not production-ready.



## Author

Siyambulela Tala

GitHub: [tsiyambulela-afk](https://github.com/tsiyambulela-afk)
