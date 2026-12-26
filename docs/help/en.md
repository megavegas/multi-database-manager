# How to use this panel

This guide is for the site manager. Each section names the same buttons you see on the screen.

You do not need to be a programmer. Follow the steps. At the end run the health check. Green means the site works. Red means go back to the previous state.

## What is this panel for?

This panel does two practical jobs: it splits the WooCommerce store from the WordPress database, or it moves the whole site to another database.

The benefit of a split is that orders, cart sessions, and store job queues live on a separate database, so the WordPress core stays lighter.

The benefit of changing the database is that you can move the site to another MySQL server, or if needed to PostgreSQL, SQLite, SQL Server, or MongoDB.

A correct result for you is: the site opens, login works, the dashboard opens, and if you have a store, products and orders can be read.

## Before any change

First back up the whole site and the database.

If you can, try this on a staging copy first, not on the live site.

Someone with WordPress admin access and permission to create a database should do this work.

Do not delete any old database or table until the health check is green.

## Map of this screen

Health check: tells you whether the site is healthy after the work.

Split store: store database details and turning the split on.

Change database: details of the new main database.

Copy data: dry test first, then the real copy. The dry test changes nothing.

Help: this text. Change the panel language at the top of the page.

## What the connection fields mean

Engine: the database type. For a live site, usually choose MySQL / MariaDB.

Host: the database server address. Often localhost.

Port: the port number. Changing the engine fills the usual port.

Database name: the new database name. For SQLite, write the file path.

Username and password: the account that can open that database. If you leave the password empty, the old password stays.

Test connection only checks that a connection works. It does not move data yet.

## Split the store, step by step

This job moves store-owned tables to a separate database. Products, posts, users, and settings stay on the WordPress database so the store does not break.

1. Ask the host to create an empty store database and give you the name, user, and password.
2. Open Split store. Enter the details. Press Test connection. If it succeeds, save. Do not tick store split yet.
3. Open Copy data. Press Dry-test store split. You should see table and row counts, with no errors.
4. If the test is good, press Copy store tables and wait until it finishes.
5. Go back to Split store. Tick Turn store split on. Leave the old-tables box ticked. Save.
6. Open one product, the cart, and the homepage yourself. Then run the health check.

## Change the main database, step by step

This job copies all site data to the new database. Until the new engine is turned on, the site still reads the old database.

1. Create the empty destination database. Back up the current site and database.
2. Open Change database. Enter the destination engine and details. Test the connection and save. Do not turn the new engine on yet.
3. On Copy data, first press Dry-test main database change. If there is no error, press Copy all data to the new database.
4. Come back, tick Turn the new engine on, and save.
5. Log out of the dashboard and log in again. Open the homepage. Then run the health check.

## How do you know the work succeeded?

Green means the main jobs worked. Yellow means the server could not open a page from inside itself; open the homepage, login, and dashboard in your browser.

Red means some jobs failed. Press Go back to the previous state. That button turns the engine and split off and does not delete copied data.

After going back, run the check again until it is green. Then find the cause; usually wrong connection details or an incomplete copy.

If the dashboard will not open at all, ask the host to rename wp-content/db.php for a while so WordPress returns to the usual database.

## Which engine should you choose?

For a live site, MySQL / MariaDB is the safest choice, especially if the store is also split and both sides are MySQL on the same server.

PostgreSQL, SQLite, and SQL Server need the matching PHP extension. If Test connection fails, first ask the host whether that extension is installed.

For SQLite, the database name is a file path. Example: wp-content/hamta-wp.sqlite inside the site folder.

MongoDB runs only a limited set of WordPress commands. It is not recommended for a live store.

If the store engine is different from WordPress, tick the different-engine box and try a staging copy first.

## What not to do

Do not delete the old database or tables before the check is green.

Do not turn the engine on before the real copy; the site would connect to an empty database.

Do not put the database password in public email or git.

If another plugin already owns db.php, do not delete it by hand; take a backup first.

Do not start a split on the live site without a staging copy and a backup.

