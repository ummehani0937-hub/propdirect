# PropDirect – Integration Test Checklist

Tested on: http://propdirect-ummehani.ct.ws
Tester: ____________  Date: ____________

| # | Module | Test steps | Expected result | Result (Pass/Fail) | Notes |
|---|--------|-----------|-----------------|--------------------|-------|
| 1 | API / DB | Open `/api/index.php?r=bootstrap` | `"ok":true` with properties, plans, projects | | |
| 2 | Home | Open site | Hero, stats, Top Verified Listings load | | |
| 3 | Search | Search by locality / title, select type | Matching properties shown | | |
| 4 | City filter | Select a city from dropdown | Only that city's listings | | |
| 5 | Tabs | Buy / Rentals / Commercial | Correct purpose listings | | |
| 6 | Register | Create new account (valid mobile 10 digits) | Account created, logged in | | |
| 7 | Register validation | Wrong mobile / duplicate email | Proper error message | | |
| 8 | Login | Valid credentials | Logged in, name shown | | |
| 9 | Login (wrong) | Wrong password | Error shown, no login | | |
| 10 | Logout | Click logout | Back to Guest Visitor | | |
| 11 | Save property | Click heart on a property | Saved; shows in My Workspace | | |
| 12 | Unsave | Click heart again | Removed from saved | | |
| 13 | Plans | Open Owner Plans | 3 plans with price and perks | | |
| 14 | Checkout | Buy a plan | Payment success, transaction ID, subscription active | | |
| 15 | GST | Check total at checkout | Base price + 18% GST | | |
| 16 | Contact unlock | Unlock an owner contact | Contact visible, quota reduces | | |
| 17 | Site visit (no plan) | Try booking without plan | Locked / asks to buy plan | | |
| 18 | Site visit (with plan) | Book visit after buying plan | Appointment created | | |
| 19 | Appointment update | Reschedule / cancel visit | Status updated | | |
| 20 | Post property | Fill and submit Post Free Property | Property saved (pending/active) | | |
| 21 | New Projects | Open projects, send enquiry | Enquiry saved | | |
| 22 | EMI calculator | Enter amount, rate, tenure | Correct EMI shown | | |
| 23 | Newsletter | Subscribe with email | Success message | | |
| 24 | Admin login | Login with admin account, open Admin Portal | Dashboard data loads | | |
| 25 | Admin property | Approve / edit / delete property | Change reflected on site | | |
| 26 | Admin appointments | Change appointment status | User sees updated status | | |
| 27 | Admin plans | Edit a plan | New values on Owner Plans page | | |
| 28 | Security | Open admin_data while logged out | Access denied | | |
| 29 | Responsive | Open on mobile width | Layout fits, menu works | | |
| 30 | Dark theme | Toggle Dark Theme | Theme changes properly | | |
| 31 | Data persistence | Refresh page after actions | Data remains (from DB) | | |

## Summary

- Total tests: 31
- Passed: ____
- Failed: ____
- Open bugs: ____
