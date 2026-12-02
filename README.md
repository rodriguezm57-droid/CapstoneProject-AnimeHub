 **AnimeHub**

AnimeHub is a web application that allows users to explore anime, create accounts, and manage their personal WatchList.

 **Project Check-In 2**

**Date: December 2, 2026**

 **Application Updates**

- Updated the WatchList with a neon interface.
- Connected the application to MariaDB using PHP.
- Added anime posters, genre tags, and search filters.
- Implemented watch status management.
- Integrated login and logout functionality.

 **Application Screenshots**

![AnimeHub WatchList]

<img width="1839" height="882" alt="Screenshot 2026-12-02 142139" src="https://github.com/user-attachments/assets/b3b75efb-eb01-470c-8b28-a80de607d33c" />



 **Database Records**

![MariaDB Records](database.png)

<img width="1578" height="645" alt="Screenshot 2026-12-02 142324" src="https://github.com/user-attachments/assets/e5b23385-6feb-46d1-af35-8ab65c7bd5f0" />


 **CRUD Workflow**

 **Create**
Users can add an anime to their WatchList.

<img width="375" height="211" alt="image" src="https://github.com/user-attachments/assets/9d4d5bc0-27a5-444d-9b18-223828a4722a" />


 **Read**
Users can view anime saved to their WatchList.

<img width="822" height="702" alt="Screenshot 2026-12-02 144110" src="https://github.com/user-attachments/assets/80dd5a84-e85a-4665-b937-921a9f145fa5" />
<img width="1226" height="690" alt="Screenshot 2026-12-02 143452" src="https://github.com/user-attachments/assets/235e49e3-f520-40a0-b06f-3f14a097d78b" />
<img width="1578" height="645" alt="Screenshot 2026-12-02 142324" src="https://github.com/user-attachments/assets/f1f97ae6-7274-46e8-a30a-e058c5237e1f" />
<img width="473" height="393" alt="Screenshot 2026-12-02 144131" src="https://github.com/user-attachments/assets/a8cf9fd9-5523-4842-a798-e58377bdc448" />
<img width="1839" height="882" alt="Screenshot 2026-12-02 142139" src="https://github.com/user-attachments/assets/9a25f8c5-7265-49a9-83c9-5e303d1a2f0d" />
<img width="473" height="393" alt="image" src="https://github.com/user-attachments/assets/dcf6746c-4a68-475f-b2cd-0f0856d479eb" />


 **Update**
Users can change their watch status to Watching, Completed, or Plan to Watch.

<img width="473" height="393" alt="image" src="https://github.com/user-attachments/assets/043114c9-f517-4db6-96ec-88f3a5860002" />


 **Delete**
Users can remove anime from their WatchList.

<img width="473" height="393" alt="image" src="https://github.com/user-attachments/assets/a0fe66c1-959c-4c5d-8dd5-1a925ed4ccbb" />


**Validation and Security**

- Prepared SQL statements help prevent SQL injection.
- User sessions identify logged-in users.
- Password hashing protects user passwords.
- Watch status inputs are restricted to supported options.
- CSRF tokens help protect WatchList requests.
- Database credentials are stored outside the public website folder.

**Remaining Tasks**

- Complete final CRUD testing.
- Verify user account security.
- Test integration between all application pages.
- Review and merge team contributions.
- Prepare for the final presentation.

 **Known Issues**

- Final integration testing is still needed.
- The application requires Apache and MariaDB to be running.
- Complete CRUD functionality still needs to be verified.
