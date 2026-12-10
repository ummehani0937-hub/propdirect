# PropDirect – Integration Test Checklist

Tested on: http://propdirect-ummehani.ct.ws
Tester: Shaikh Ummehani Date: 10-12-2026

| # | Module | Test steps | Expected result | Result (Pass/Fail) | Notes |
|---|--------|-----------|-----------------|--------------------|-------|
| 1 | API / DB | Open `/api/index.php?r=bootstrap` | `"ok":true` with properties, plans, projects |Pass| |
| 2 | Home | Open site | Hero, stats, Top Verified Listings load |Pass| |
| 3 | Search | Search by locality / title, select type | Matching properties shown |Pass| |
| 4 | City filter | Select a city from dropdown | Only that city's listings |Pass| |
| 5 | Tabs | Buy / Rentals / Commercial | Correct purpose listings |Pass| |
| 6 | Register | Create new account (valid mobile 10 digits) | Account created, logged in |Pass| |
| 7 | Register validation | Wrong mobile / duplicate email | Proper error message |Pass| |
| 8 | Login | Valid credentials | Logged in, name shown |Pass| |
| 9 | Login (wrong) | Wrong password | Error shown, no login |Pass| |
| 10 | Logout | Click logout | Back to Guest Visitor |Pass| |
| 11 | Save property | Click heart on a property | Saved; shows in My Workspace |Pass| |
| 12 | Unsave | Click heart again | Removed from saved |Pass| |
| 13 | Plans | Open Owner Plans | 3 plans with price and perks |Pass| |
| 14 | Checkout | Buy a plan | Payment success, transaction ID, subscription active |Pass| |
| 15 | GST | Check total at checkout | Base price + 18% GST |Pass| |
| 16 | Contact unlock | Unlock an owner contact | Contact visible, quota reduces |Pass| |
| 17 | Site visit (no plan) | Try booking without plan | Locked / asks to buy plan |Pass| |
| 18 | Site visit (with plan) | Book visit after buying plan | Appointment created |Pass| |
| 19 | Appointment update | Reschedule / cancel visit | Status updated |Pass| |
| 20 | Post property | Fill and submit Post Free Property | Property saved (pending/active) |Pass| |
| 21 | New Projects | Open projects, send enquiry | Enquiry saved |Pass| |
| 22 | EMI calculator | Enter amount, rate, tenure | Correct EMI shown |Pass| |
| 23 | Newsletter | Subscribe with email | Success message |Pass| |
| 24 | Admin login | Login with admin account, open Admin Portal | Dashboard data loads |Pass| |
| 25 | Admin property | Approve / edit / delete property | Change reflected on site |Pass| |
| 26 | Admin appointments | Change appointment status | User sees updated status |Pass| |
| 27 | Admin plans | Edit a plan | New values on Owner Plans page |Pass| |
| 28 | Security | Open admin_data while logged out | Access denied |Pass| |
| 29 | Responsive | Open on mobile width | Layout fits, menu works |Pass| |
| 30 | Dark theme | Toggle Dark Theme | Theme changes properly |Pass| |
| 31 | Data persistence | Refresh page after actions | Data remains (from DB) |Pass| |

## Summary

- Total tests: 31
- Passed: 31
- Failed: 0
- Open bugs: 0
