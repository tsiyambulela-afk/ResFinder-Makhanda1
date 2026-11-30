# Project charter and business requirements
Objective: help Makhanda students compare accommodation and submit enquiries/applications while enabling landlords to manage listings and administrators to moderate them.
Stakeholders: students, landlords, platform administrators. Rhodes University is not a project partner.
Success criteria: a student can find a matching approved listing, compare costs, save it and submit an application; the owning landlord can decide on it; administrators can approve listings. These are acceptance criteria, not measured outcomes.

## Functional requirements
FR1 Register and authenticate student/landlord accounts; administrator provisioned by seed.
FR2 Landlord creates/edits own listing; edits return listing to pending moderation.
FR3 Administrator approves/rejects listings and views registered accounts.
FR4 Public searches approved available properties by text, price and amenities.
FR5 Public compares up to three listings, views map and calculates budget.
FR6 Student saves approved properties and submits one application per property.
FR7 Owning landlord accepts/rejects pending applications; acceptance reduces available room count in a transaction.
FR8 Student views own application statuses.

## Non-functional requirements
Responsive layout, readable controls, prepared queries, hashed passwords, role and ownership checks, CSRF protection. Production performance, accessibility and security remain to be tested. Minimise personal data and comply with applicable POPIA requirements before launch.

## ERD (Mermaid)
```mermaid
erDiagram
 USERS ||--o{ PROPERTIES : owns
 USERS ||--o{ APPLICATIONS : submits
 PROPERTIES ||--o{ APPLICATIONS : receives
 USERS ||--o{ FAVOURITES : saves
 PROPERTIES ||--o{ FAVOURITES : saved_in
```
Users.id is primary key; properties.owner_id references users.id; applications links users and properties with a unique pair; favourites uses a composite primary key of user_id and property_id.

## Process model
```mermaid
flowchart TD
 A[Landlord creates listing] --> B[Pending moderation]
 B --> C{Admin approves?}
 C -->|Yes| D[Public listing]
 C -->|No| E[Rejected listing]
 D --> F[Student applies]
 F --> G{Landlord decision}
 G -->|Accept if room available| H[Accepted and room count reduced]
 G -->|Reject| I[Rejected]
 H --> J[Student views status]
 I --> J
```
## Work breakdown structure
1. Requirements and data model
2. Database and authentication
3. Listing and moderation workflows
4. Search, comparison, map and budget tools
5. Applications and dashboards
6. Integration testing and deployment preparation

## Future scope
Photo upload with secure storage, viewing appointments, verified accreditation, analytics, roommate matching, notifications, user suspension, lease management. Validate requirements with actual students and landlords before expanding.
