# Card Vault
CIS 334 Final Project
Phillip Francine

Card Vault is a Magic: The Gathering collection tracker. You make an account, create binders, and add cards to the binders with the set, condition, how many you have and what you think each one is worth. Anyone can browse the binders and search them by card name or set and sort by newest or by value, but you have to be logged in and be the owner (or the admin) to change or delete anything.

![Home page](docs/screenshots/01-home.jpg)

I built it the same way as my weekly assignments repo. The `App\` namespace points at `src/`, all the classes for this app are in one folder (src/CardVault/), the twig templates are in templates/cardvault/, logs go in storage/logs/, the database login comes out of a .env file with Symfony Dotenv and public/index.php is the only entry point. Every page is index.php?action=something and Application::run() matches the action to a controller method.

## Setup

You need PHP 8.4 with pdo_mysql, Composer and MySQL 8. I used ServBay for all of that.

1. run `composer install` to get Twig, Monolog and Symfony Dotenv
2. copy .env.example to .env and fill in the database values. The keys are CARDVAULT_DB_HOST, CARDVAULT_DB_PORT, CARDVAULT_DB_NAME, CARDVAULT_DB_USER and CARDVAULT_DB_PASSWORD. Mine are 127.0.0.1, 3306, card_vault, root and the ServBay root password. .env is in the .gitignore so it never gets committed.
3. import database-exports/mydb.sql. phpMyAdmin works, or from a terminal `mysql -u root -p < database-exports/mydb.sql`. That creates the card_vault database, the three tables and the seed data (3 users, 14 binders, 102 cards).
4. from the project folder run `php -S 127.0.0.1:8000 -t public public/index.php` and go to http://127.0.0.1:8000/index.php
You can also just point a ServBay site at the public folder instead of step 4.

### Demo accounts
The passwords in the sql file are real password_hash() bcrypt hashes. You can log in with the username or the email.

- alice / Password123! (alice@example.com) normal user, has 6 binders. One of them is the MH3 Trade Binder with 30 cards so you can see the pagination on page 2
- bob / Password123! (bob@example.com) normal user, 5 binders
- admin / Admin123! (admin@example.com) admin role, 3 binders of their own but can edit or delete anybody's binder

## How it is laid out

public/index.php is the front controller. It loads the composer autoloader and the .env, makes the logger, starts the session (named cis334_card_vault with httponly and samesite set) and then calls `Application::run($method, $_GET, $_POST)`. run() returns a Response object which is just the body, the status code and an optional Location for redirects, and index.php sets the status and echos the body or sends the header. If anything blows up and gets all the way out, index.php catches it, logs it and shows a plain 500 page.

Everything else is in src/CardVault:

* Application.php builds all the objects (PDO through the factory, the repositories, UserSession, Authentication, Twig, the controllers) and has the big match() on the action
* Controller.php is the abstract base with the twig environment, render(), requireUser() and requireCsrfToken()
* DefaultController.php does the homepage and the error pages (400, 403, 404, 405, 500)
* AccountController.php is register, login, logout and the My vault page
* BinderController.php and CardController.php are the CRUD for binders and cards
* ApiController.php is two JSON endpoints
* Response.php and RequestInput.php. RequestInput has the static helpers that turn a query string value into an int id or a page number or a money amount without trusting it
* DatabaseConfig.php, Database.php, MySqlDatabase.php, DatabaseFactory.php and MySqlDatabaseFactory.php are the same database classes as class 11, just with the CARDVAULT_ prefix
* UserRepository.php, BinderRepository.php and CardRepository.php have all the SQL. They take the PDO object in the constructor.
* EscapesLikePatterns.php is a trait the two repositories that do LIKE searches share
* User.php, Binder.php and Card.php are the models. They validate in property hooks.
* UserRole.php, Rarity.php, CardCondition.php and CardSort.php are enums
* BinderOrdering.php is an interface and NewestFirstOrdering, OldestFirstOrdering, HighestValueOrdering, MostCardsOrdering and TitleOrdering implement it
* Paginator.php does the page math
* UserSession.php wraps the apps part of $_SESSION (user id, csrf token, flash notice, the page you were trying to get to before login)
* Authentication.php knows who is logged in and does attempt()/login()/logout()
* LoggerFactory.php makes the Monolog logger
* and then a bunch of exception classes. CardVaultValidationException is abstract and EmptyValueException, ValueTooLongException, InvalidQuantityException, InvalidPriceException and CardVaultInvalidFormatException extend it. RecordNotFoundException, AccessDeniedException, AuthenticationRequiredException and InvalidCsrfTokenException are separate RuntimeExceptions.

templates/cardvault has base.html.twig, home, error, the account/ binder/ and card/ folders and two partials (_binder_card and _pagination). Bootstrap 5.3.8 from the CDN like the weekly assignments.

## The actions

These are all index.php?action=...

home (GET) is the stats, newest binders and most valuable binders
binders (GET) is browse. takes q, set, sort and page
binder&id=N (GET) is one binder with its cards. takes cq, csort and page for the card list
register and login (GET shows the form, POST submits it)
logout (POST only, it is a form with the csrf token)
account (GET, logged in) is My vault
binder-create (GET/POST, logged in)
binder-edit&id=N and binder-delete&id=N (owner or admin, delete is POST only)
card-create&id=BINDERID (GET/POST, owner or admin)
card-edit&id=CARDID and card-delete&id=CARDID (owner or admin, delete is POST only)
api-binders (GET) JSON version of browse with the same q/set/sort/page
api-binder&id=N (GET) JSON of one binder and all of its cards

If you GET a POST only action you get a 405. If the id is missing or not a positive number you get a 400.

## concpts

**Front controller and controllers**
index.php is the only php file the web server can see. Application::run() is the dispatcher, the abstract Controller holds twig and render(), and DefaultController::error() renders every error page with the right status code. The four real controllers all extend Controller.

**Database classes and repositories**
DatabaseConfig::fromEnvironment('CARDVAULT_') reads and validates the .env values. DatabaseFactory::forConfiguration() gives back a MySqlDatabaseFactory, createDatabase() makes a MySqlDatabase and connect() returns the PDO. The repositories get that PDO and prepare() every statement and bindValue() every parameter with the PDO::PARAM_ type, and each row gets turned into a model in a private createX() method. Emulated prepares are turned off. User input never gets concatenated into the SQL, the ORDER BY comes from the ordering object or the CardSort enum and never straight from the query string.

**Models with property hooks and exceptions**
User, Binder and Card validate in the property set hooks like Post and Member did. A blank or too long value throws EmptyValueException or ValueTooLongException, a bad number throws InvalidQuantityException or InvalidPriceException and they all extend CardVaultValidationException so the controller can catch the whole family at once. The controllers also check every field themselves first so the form can show all the errors at the same time and keep what you typed (that is the 422 response). Card::totalValue is a get hook that just does quantity * price.

**Interface, implementations and a trait**
BinderOrdering has key(), label() and orderBy(). The five ordering classes implement it, Application::run picks one based on the sort value and BinderRepository::search() only ever asks it for the ORDER BY. It doesnt care which one it got so adding a new sort is one new class. The two repositories that search with LIKE use the EscapesLikePatterns trait so a % or _ that the user types doesnt turn into a wildcard. I did the card sorting with an enum instead (CardSort) so both ways are in there.

**Enums with methods**
Rarity and CardCondition have label() and badgeClass() like PostPurpose did, and fromInput() turns a form value into a case or null. UserRole is user or admin.

**Sessions and Monolog**
UserSession takes $_SESSION by reference the way GameSession did and only touches its own key in it. It holds the logged in user id, the csrf token, a one time notice for the next page and the page a guest was trying to reach before being sent to login. LoggerFactory::create() builds Monolog with the JSON formatter writing to storage/logs/cardvault/card-vault.log (everything) and errors.log (errors only). Logins, failed logins, bad csrf tokens, denied edits and every create/update/delete get logged with the ids. The folder is in .gitignore and gets created the first time something is logged.

**Auth and authorization**
User::register() uses password_hash() and User::verifyPassword() uses password_verify(). UserSession::login() regenerates the session id. Controller::requireUser() throws AuthenticationRequiredException and run() turns that into a redirect to the login page, and after you log in you land where you were going. User::canEdit($binder) is true for the owner or an admin. BinderController and CardController check it on the GET for the form AND on every POST and throw AccessDeniedException (403) if it fails, so you cant get around it by forging the request. The edit and delete buttons are also just not shown to people who arent the owner.

**CSRF and XSS**
Every form that changes something has a hidden _token field with the session token. requireCsrfToken() compares it with hash_equals() and if it doesnt match you get a 403. Logout is a POST form for the same reason. Twig has autoescape on and strict_variables on, so everything that gets printed is escaped and a typo in a template fails instead of printing nothing. If you put a <script> tag in a binder description it just shows up as text.

**Lists, search, sort, pagination**
The browse page searches the binder title, description and the cards inside it (name, set code, set name), can filter by set, has the five sorts and shows 12 per page. The binder page searches and sorts the cards and shows 25 per page, alices MH3 binder has 30 so there is a page 2. Paginator does the math and _pagination.html.twig draws the bootstrap pagination.

## Database

The ERD is in docs/ERD.md and docs/erd.svg.

users has id, username (unique), email (unique), password_hash, role, created_at.
binders has id, user_id (FK to users), title, description, created_at, updated_at.
cards has id, binder_id (FK to binders), name, set_code, set_name, collector_number, rarity, card_condition, is_foil, quantity, price, notes, created_at, updated_at.

Both foreign keys are ON DELETE CASCADE so deleting a binder deletes its cards. The binder totals (card count, copies, value) are never stored, BinderRepository does COUNT and SUM(quantity * price) every time so they cant go stale. price is DECIMAL(10,2). The column is called card_condition because CONDITION is a reserved word in MySQL and I didnt want to deal with that. Importing mydb.sql again puts everything back to the seed data.

## Assumptions I made

- every binder is public to look at, only editing is restricted. I didnt do private binders.
- the admin role is just a column on users. There is no admin screen, admin just gets to edit/delete anything.
- the price is whatever the owner says the card is worth. Live prices would need an outside API and wasnt required.
- a card row is one printing in one condition so the same card name can be in a binder twice (like a NM copy and a LP copy at different prices)
- 12 binders per page and 25 cards per page, the cards list is the one that realistically goes over 25.
- Styling is Bootstrap from the CDN with a few lines of css in base.html.twig. Client side validation is just the html5 attributes (required, minlength, maxlength, pattern, min, max, step) plus a confirm() on delete. The server always checks again.

## Screenshots

![Home](docs/screenshots/01-home.jpg)
Home page with the vault stats

![Browse](docs/screenshots/02-browse-search-sort.jpg)
Browse with a search and sorted by value

![Binder detail](docs/screenshots/03-binder-detail-owner.jpg)
A binder as the owner, so the edit buttons are there

![Login](docs/screenshots/04-login.jpg)
Login page

![My vault](docs/screenshots/05-my-vault.jpg)
My vault

![Add card](docs/screenshots/06-add-card-form.jpg)
Add card form

![Validation](docs/screenshots/07-validation-errors.jpg)
Validation errors, the form keeps what you typed

![403](docs/screenshots/08-forbidden-403.jpg)
403 when you try to edit someone elses binder



Not done: password reset, email verification, file uploads, automated tests.
