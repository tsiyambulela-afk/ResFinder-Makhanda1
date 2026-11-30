# Manual acceptance tests (not yet executed)
| Test | Expected result |
|---|---|
| Import schema and run seed | Three accounts and four approved fictional listings |
| Register student and log in | Student dashboard; duplicate email rejected |
| Invalid password | Login rejected |
| Search by area and maximum rent | Only matching approved available listings |
| Compare two listings | Side-by-side details |
| Budget 6000, rent 3500, food 1200, transport 300, other 500 | R500 remaining |
| Save listing | Appears in student dashboard |
| Apply twice to same property | Second application rejected |
| Landlord creates listing | Pending, hidden from public |
| Admin approves listing | Visible when rooms available |
| Landlord edits approved listing | Pending again |
| Landlord accepts application | Student sees accepted; rooms decrease by one |
| Attempt to accept again | Rejected; room count unchanged |
| Student attempts admin action | HTTP 403 |
| Landlord attempts to edit another owner's listing | Access denied |
| POST without CSRF token | HTTP 403 |
| HTML in listing description | Displayed as text, not executed |
| Map with internet | Demo pins displayed |
| Mobile browser | Responsive layout, usable controls |

Executed in build environment: PHP lint on all PHP files and Node syntax check on app.js. Database integration not executed (no MySQL server or PDO MySQL driver available). Record actual results locally before claiming tests passed.
