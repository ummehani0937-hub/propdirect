-- PropDirect: plan limits update (phpMyAdmin -> propdirect database -> SQL tab -> paste -> Go)
UPDATE plans SET contact_limit = 10, visit_limit = 5,
  perks = '["Unlock 10 Owner Contacts","Schedule up to 5 Site Visits","Standard Email Support"]'
WHERE id = 'basic';

UPDATE plans SET contact_limit = 20, visit_limit = 10,
  perks = '["Unlock 20 Owner Contacts","Schedule 10 Site Visits","Priority Booking Slots","Instant Price Drop Alerts"]'
WHERE id = 'premium';

-- Elite is unchanged.
SELECT id, name, contact_limit, visit_limit, perks FROM plans;
