# Confidential Performance Evaluation

A web application for team leads to record confidential performance assessments, for officials to enter written exam scores, and for an admin to follow the progress. Plain PHP and MySQL, made for cPanel hosting. No `.php` appears in any address.

- **Admin:** creates team leads and officials, uploads the employee list, sets up the written exams, sees the status of every entry, reviews scores, reopens an assessment, exports and erases the data.
- **Team lead:** adds modules, sub-modules with their leads, and personnel, then assesses each person with 20 questions in English and Malayalam. A submitted assessment is locked.
- **Official:** enters the scores of the written exams, and sees nothing else.

## Requirements

- PHP 8.1 or later with `pdo_mysql` and `mbstring`
- MySQL 8, or MariaDB 10.6 or later
- Apache or LiteSpeed with `.htaccess` support (normal on cPanel)
- HTTPS (cPanel AutoSSL is enough)

## Install on cPanel

1. **Subdomain:** in *Domains*, create one, for example `evaluation.yourdomain.com` (or use an existing domain with an empty folder). Note its document root folder.
2. **SSL:** in *SSL/TLS Status*, run AutoSSL and wait until the subdomain shows a valid certificate.
3. **PHP version:** in *MultiPHP Manager*, choose PHP 8.1 or later for the subdomain.
4. **Database:** in *MySQL Databases*, create a database and a user with a strong password, and give the user *All Privileges* on that database.
5. **Tables and questions:** open *phpMyAdmin*, select the new database, choose *Import*, and import `database/install.sql`.
6. **Files:** put the project files in the document root, in one of these ways:
   - *Git Version Control* > *Create*, with this repository's address and `/home/shooting/repositories/gntra2` as the path. Then *Manage* > *Pull or Deploy* > *Deploy HEAD Commit*. The file `.cpanel.yml` copies the site to `/home/shooting/public_html/gntra.com`. Change the path there if the site moves.
   - Download the repository as a ZIP from GitHub, upload it in *File Manager*, and extract it. Move the contents so that `.htaccess`, `app` and `public` are directly inside the document root. Turn on *Show Hidden Files* to see `.htaccess`.
7. **Better, if your hosting allows it:** set the document root of the subdomain to the project's `public` folder. If not, the main `.htaccess` already blocks every other folder.
8. **Configuration:** in *File Manager*, copy `config/config.example.php` to `config/config.php` in the website folder (not in the repository folder). Fill in the database details, and type a long random text (20 characters or more) as `setup_key`. Set the file permission to 600.
9. **First admin:** open `https://evaluation.yourdomain.com/setup`, enter the setup key and create your account. The page then stops working. Empty `setup_key` in `config.php` afterwards.
10. **Settings:** sign in, open *Settings*, and enter your name, designation and contact (they appear in the login disclaimer), the assessment period and the last date.
11. **Check:** open `https://evaluation.yourdomain.com/config/config.php`. It must show "Page not found".

If a page shows "Something went wrong", read `storage/logs/app.log` in File Manager. The `storage/logs` folder must be writable (permission 755).

## Daily use

1. Admin adds a team lead, or uploads many at once from a CSV file (*Team leads* > *Upload CSV*, with the columns Name, Email, Mobile). Send each temporary password privately. They are shown only once.
2. The team lead sets a new password, then adds a module, sub-modules with leads, and personnel.
3. Each answer is saved at once. **Pending** means nothing is saved, **Ongoing** means something is saved, **Submitted** means locked.
4. After submission, *Report* opens a printable page of that person in a new tab, with all scores, remarks and the submission time. Use Print, then *Save as PDF*, to keep a copy. The admin's report also includes the Deputy Director review.
5. If a mistake is found after submission, the admin can reopen that assessment for the team lead, or correct it directly with *Edit entry*. Both need a reason, and a correction is shown on the assessment and its report.
6. The admin can delete an entry of a team lead from *Personnel* or from the report. This cannot be undone.

### Written exams

1. Admin uploads the employees: *Employees* > *Upload CSV*, with the columns Employee ID, Name, Email, Category (Empanelled or On-role). Uploading an employee ID again updates that employee.
2. Admin adds the exam: *Exams* > *Add exam*, with its name, number of series (up to 20) and total marks. The highest marks of each series, for example `10,15,22,3` for a total of 50, are optional.
3. Admin adds the official: *Officials* > *Add official*, and sends the temporary password privately.
4. The official opens the exam, types the marks of each series and presses *Save scores*. The total is calculated. Officials can correct saved marks, and every correction is kept in *Activity*.
5. Admin sees, corrects and exports the scores from *Exams* > *View scores*.

### Reports

*Reports* > *Employees performance result* lists every employee in the master with the team leader score, the team leader and the written exam results, and exports them to CSV. Only submitted assessments count. Several entries for one employee are averaged and their number is shown. The score is the team leader's own total, not the final score from the admin review. The total adds the team leader score (out of 100) and the marks of all exams, and is marked *Incomplete* while any of them is missing. A filter lists the employees whose team leader score or exam result is missing.

Assessments are matched to the employee master by employee ID. If the ID is empty or not in the master, they are matched by name and category when exactly one employee fits, and marked *Matched by name*. The rest are listed above the report.

| Category | Roles allowed |
| --- | --- |
| Empanelled | Software, Mobile, Data, UI-UX, Help Desk |
| On-role (IKM Employees): part evaluation, not for any promotion | Software, Mobile, QA, Data |

Total = points ÷ (5 × questions scored, leaving out NA) × 100. Grades: A+ from 90, A from 75, B from 60, C from 45, D below 45.

## Update

Update the files (*Git Version Control* > *Manage* > *Pull or Deploy*: first *Update from Remote*, then *Deploy HEAD Commit*). Deployment never touches `config/config.php`. If you upload a ZIP instead, do not replace that file. New tables are added by the site itself when an admin next opens a page; existing data is not touched. If the questions changed, import `database/install.sql` again in phpMyAdmin. It never changes staff data.

If the repository is private, cPanel needs an SSH deploy key to pull from GitHub. Uploading the ZIP works without one.

## Backup and end of use

- **Backup:** export the database from phpMyAdmin, protect the file with a password (for example an encrypted 7-Zip archive), and keep it off the server. Never put it in this repository.
- **When the work is over:** *Settings* > *Download all data* and export the scores of each exam, then *Erase all data*. Also delete old database backups in cPanel, then remove the subdomain and the database.

## Development

```
cp config/config.example.php config/config.php   # set force_https to false
npm install
npm run css                                       # after changing the design
php bin/build-install-sql.php                     # after changing docs/questions.json
php tests/run.php http://localhost:8080           # ERASES the database; its name must end in "test"
```

| Folder | Contents |
| --- | --- |
| `public/` | The only folder open to the web: router entry, CSS, JavaScript, fonts |
| `app/` | Router, sign-in, scoring, assessments, controllers |
| `views/` | Pages |
| `database/` | `schema.sql` (tables) and `install.sql` (tables, roles and questions) |
| `docs/questions.json` | The questions in English and Malayalam |

Fonts: Inter and Noto Sans Malayalam, both under the SIL Open Font License 1.1.
