# GINJO LINKER — Complete Setup Guide
# Jimma University · CBTP Phase 3

## STEP 1 — Start XAMPP
Open XAMPP Control Panel → Click START on Apache and MySQL (both green).

## STEP 2 — Copy Files
Copy the entire ginjo-linker folder into:
  C:\xampp\htdocs\ginjo-linker\

## STEP 3 — Create Database
1. Go to http://localhost/phpmyadmin
2. Click "New" → name it: ginjo_linker → Create
3. Click ginjo_linker → SQL tab
4. Open db/schema.sql → Select All → Copy → Paste → Go
   ✅ 13 tables will be created automatically

## STEP 4 — Open in VS Code
File → Open Folder → C:\xampp\htdocs\ginjo-linker
ng:   http://localhost/ginjo-linker/frontend/index.html
## STEP 5 — Test
- Landi
- Login:     http://localhost/ginjo-linker/frontend/login.html
- Register:  http://localhost/ginjo-linker/frontend/register.html
- Admin:     http://localhost/ginjo-linker/frontend/dashboard-admin.html
- Donor:     http://localhost/ginjo-linker/frontend/dashboard-affluent.html

## DEFAULT ADMIN LOGIN
Email:  jonex@ginjokebele.gov.et
Password: password

## SYSTEM FLOW
1. Donor registers → Status = pending
2. Admin approves donor (Affluents panel → ✓ Approve)
3. Admin registers destitute (Destitutes panel → + Register New)
4. Admin creates match (Matching panel → + Create Match)
5. Admin accepts match → Status = accepted
6. Donor logs in → sees match → donates via CBE bank / agent office
7. Admin marks complete → Destitute status = supported
8. Reports: Admin → Reports panel | Donor → History panel

## TROUBLESHOOTING
- "Cannot connect": Make sure Apache + MySQL are running in XAMPP
- "DB failed": Open backend/config/db.php — DB_PASS should be '' (empty)
- "Invalid login": Run schema.sql again in phpMyAdmin
- White page: In php.ini set display_errors = On, restart Apache

## BANK NOTE
GinjoLinker does NOT process real bank transactions.
Financial donations go through CBE directly.
This system tracks and records those transfers only.
Agent office handles health and material donations physically.

GinjoLinker · Jimma University · CBTP Phase 3
Group: Naol, Meareg, Lemi, Robera, Natoli · Advisor: Mr. Dawud Y.
