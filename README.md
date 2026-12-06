# MemoDeck

**Target user:** students of a class preparing exams, and teachers who publish course decks.
**Problem:** students revise with WhatsApp photos or Google Docs, which give no personal schedule and no progress tracking.
**Solution:** MemoDeck lets a class share flashcard decks and computes a personal review schedule per student with the SM-2 spaced-repetition algorithm (implemented by hand in PHP).
**Stack:** PHP 8, MySQL (PDO), HTML5, CSS3, vanilla JavaScript. No framework, no library.

## Demo accounts

All accounts use the password `Password123!`

| Role | Email |
|---|---|
| Admin | admin@memodeck.test |
| Teacher | teacher@memodeck.test |
| Student | sara@memodeck.test (has a 6-day streak and due cards) |
| Student | amine@memodeck.test (owns a public and a private deck) |
| Student | yasmine@memodeck.test |

## Installation

Requirements: PHP 8.1+ with `pdo_mysql`, MySQL or MariaDB (for example XAMPP).

1. Clone the repository and open a terminal in the project folder.
2. Create the configuration file and edit the values if needed:
   ```
   copy config.example.php config.php
   ```
3. Create the database and load the demo data (from the project folder):
   ```
   mysql -u root -p -e "source database/schema.sql"
   mysql -u root -p -e "source database/seed.sql"
   ```
   (or import both files with phpMyAdmin, `schema.sql` first).
4. Start the development server:
   ```
   php -S localhost:8000 -t public
   ```
5. Open http://localhost:8000 and log in with a demo account.
6. Run the tests:
   ```
   php tests/sm2_test.php
   php tests/streak_test.php
   ```

## Database schema

| Table | Purpose |
|---|---|
| `users` | accounts (name, email UNIQUE, password_hash, role student/teacher/admin) |
| `decks` | decks (owner, title, course, description, is_public) |
| `cards` | cards (deck, front, back), deleted with their deck (ON DELETE CASCADE) |
| `user_decks` | decks a user follows (N-N), PRIMARY KEY (user_id, deck_id) |
| `user_cards` | SM-2 state per user and card: repetitions, interval_days, ease_factor, due_date. PRIMARY KEY (user_id, card_id), index on (user_id, due_date) |
| `review_log` | one row per rating, used for streaks and statistics |

A card has no `user_cards` row until its first review: "no row" means "new card".

## Request path: "The student clicks Good on a card"

`study.js` listens to the click (or the key `3`) -> `fetch` POST `/api/review` with the card id, the rating and the CSRF token -> `public/index.php` routes to `ApiController::review()` -> `Auth::check()` verifies the session -> `csrf_valid()` verifies the token -> `StudyService::rate()` calls `CardRepository::findForUser()` to check that the card is in a deck the user follows and may see -> `Sm2::next()` computes the new state from the state stored in the database -> `ReviewRepository::saveReview()` updates `user_cards` and inserts into `review_log` in one transaction, through prepared statements -> the controller returns JSON containing the next card and the counters -> `study.js` updates the DOM without reloading the page

## Security

- Every displayed value goes through `e()` (`htmlspecialchars`).
- Passwords: `password_hash` / `password_verify`; session id regenerated at login.
- Every protected page calls `Auth::requireLogin()`, and every deck/card action checks ownership on the server (404 for an unknown id, 403 for access denied).
- Every SQL query uses `prepare` then `execute`, with no concatenated variable.
- CSRF token on every POST form, `config.php` ignored by Git, PDO in exception mode, generic error messages for users.

## Advanced options done

1. fetch + JSON study endpoint (`POST /api/review`, no page reload)
2. Hand-drawn SVG bar chart of reviews over the last 14 days (dashboard), with a data table as a text alternative
