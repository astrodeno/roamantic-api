============================================================
  ROAMANTIC — InfinityFree Setup Guide
  Complete step-by-step. Takes about 20 minutes.
============================================================

──────────────────────────────────────────────────────────
STEP 1 — Create your InfinityFree account
──────────────────────────────────────────────────────────
1. Go to: https://infinityfree.com
2. Click "Get Free Hosting"
3. Register with your email
4. Create a hosting account
5. Choose a subdomain like: roamantic.infinityfreeapp.com
   (or use a custom domain later)
6. Wait 1-3 minutes for account to activate

──────────────────────────────────────────────────────────
STEP 2 — Create your MySQL database
──────────────────────────────────────────────────────────
1. In InfinityFree control panel, click "MySQL Databases"
2. Create a new database — note the name (e.g. epiz_12345678_roamantic)
3. Create a database user and password — write these down
4. Add the user to the database with ALL PRIVILEGES
5. Note your database host (usually "sql100.infinityfree.com" or similar)
   You can see the exact host in the MySQL Databases page

──────────────────────────────────────────────────────────
STEP 3 — Run the database schema
──────────────────────────────────────────────────────────
1. In the control panel, click "phpMyAdmin"
2. Select your database from the left sidebar
3. Click the "SQL" tab at the top
4. Open schema.sql from this package
5. Select all the text, paste it into phpMyAdmin
6. Click "Go"
7. You should see all tables created successfully

──────────────────────────────────────────────────────────
STEP 4 — Edit config/db.php
──────────────────────────────────────────────────────────
Open config/db.php and fill in your actual values:

  define('DB_HOST',    'sql100.infinityfree.com');  ← from control panel
  define('DB_NAME',    'epiz_12345678_roamantic');   ← your database name
  define('DB_USER',    'epiz_12345678');             ← your database user
  define('DB_PASS',    'your_password_here');        ← your password
  define('TOKEN_SECRET', 'any-long-random-string-50-chars-minimum-change-this');
  define('ALLOWED_ORIGIN', 'https://roamantic.netlify.app'); ← your Netlify URL

──────────────────────────────────────────────────────────
STEP 5 — Upload the backend files
──────────────────────────────────────────────────────────
1. In the control panel, click "File Manager" or "Online File Manager"
2. Navigate to htdocs/ (this is your public folder)
3. Create a folder called: api
4. Upload files in this exact structure:

   htdocs/
   ├── api/
   │   ├── auth.php
   │   ├── trips.php
   │   ├── journal.php
   │   ├── surprises.php
   │   ├── wander.php
   │   ├── ideas.php
   │   ├── vendors.php
   │   ├── events.php
   │   ├── preferences.php
   │   └── proposals.php
   ├── config/
   │   └── db.php          ← with your real values filled in
   ├── middleware/
   │   └── core.php
   └── uploads/
       └── .htaccess

IMPORTANT: Upload the entire folder structure as shown above.
Do NOT upload schema.sql or this README to the server.

──────────────────────────────────────────────────────────
STEP 6 — Update the app's API URL
──────────────────────────────────────────────────────────
1. Open Roamantic_App_v8.html in a text editor
2. Find this line (around line 1552):
   const BASE = ...
3. Change it to:
   const BASE = 'https://YOUR-USERNAME.infinityfreeapp.com/api';

4. Save and re-upload to Netlify

──────────────────────────────────────────────────────────
STEP 7 — Test the API
──────────────────────────────────────────────────────────
Open your browser and visit:
  https://YOUR-USERNAME.infinityfreeapp.com/api/auth.php?action=me

You should see:
  {"ok":false,"error":"Unauthorized — missing token"}

That means the API is running! ✓

──────────────────────────────────────────────────────────
STEP 8 — Test the full app
──────────────────────────────────────────────────────────
1. Open your Netlify URL
2. Create an account — this will call auth.php
3. You should reach the couple-link screen
4. Create a second account (use incognito tab)
5. Link the two accounts using the code
6. You now have a working couple account!

──────────────────────────────────────────────────────────
TROUBLESHOOTING
──────────────────────────────────────────────────────────

❌ "Database connection failed"
   → Check DB_HOST, DB_NAME, DB_USER, DB_PASS in config/db.php
   → Make sure the database user has ALL PRIVILEGES

❌ "Unauthorized" on every request
   → Check ALLOWED_ORIGIN matches your Netlify URL exactly
   → Try setting ALLOWED_ORIGIN to '*' temporarily for testing

❌ CORS error in browser
   → ALLOWED_ORIGIN in db.php must match your Netlify domain
   → Include https:// in the URL

❌ 500 error / blank response
   → PHP error — check InfinityFree error logs in control panel
   → Make sure all files uploaded to the right folder

❌ API URL returns 404
   → Make sure files are in htdocs/api/ not htdocs/
   → Check file names match exactly (lowercase)

──────────────────────────────────────────────────────────
FILE STRUCTURE SUMMARY
──────────────────────────────────────────────────────────

schema.sql         → Run in phpMyAdmin (once)
config/db.php      → Edit with your real DB credentials
middleware/core.php → Upload to server (don't edit)
api/auth.php       → Register, login, logout, link, me
api/trips.php      → Full trip management
api/journal.php    → Journal entries + milestones + photos
api/surprises.php  → Surprise planning
api/wander.php     → Weekly couple question
api/ideas.php      → Saved date ideas
api/vendors.php    → Marketplace partners
api/events.php     → Upcoming events
api/preferences.php → Couple preferences
api/proposals.php  → Marriage proposal feature
uploads/.htaccess  → Security (blocks PHP in uploads)

============================================================
  Built for Roamantic — roamantic.app — Nairobi, Kenya
============================================================
