# Add User Management Feature

Add a new menu named **"User"** to the application's sidebar navigation for managing user accounts.

The feature must support viewing, creating, and managing user accounts through the administrator dashboard. Implement both frontend and backend functionality with actual database integration.

Follow the existing application's design system, layout, typography, colors, spacing, sidebar navigation, and overall UI consistency.

## 1. User Management Page

Create a new page named **User** accessible from the sidebar navigation.

Display all registered user accounts in a clean and organized data table/grid.

The table must contain the following columns:

1. No.
2. NIP
3. Nama Lengkap
4. Role
5. Satuan Kerja
6. Level Satker
7. Access All
8. Status
9. Actions

Additional requirements:

- Display actual user records retrieved from the database.
- Provide a search field to search users by NIP or full name.
- Provide pagination for navigating user records.
- Display role labels as badges (Superadmin and Staff Admin).
- Display account status using clear Aktif and Tidak Aktif indicators.
- Display Access All as Ya or Tidak.
- Provide action buttons for viewing and editing user accounts.
- Add a prominent **"+ Tambah User"** button above the table.

## 2. Add User Page

When the administrator clicks the **"+ Tambah User"** button, navigate to a separate page for creating a new user account.

Create a structured form with clear field labels, appropriate input types, and validation messages.

The form must contain the following fields:

### A. NIP (`nip`)

- Input type: Text with numeric-only validation.
- Accept only 8–18 digits.
- Must be unique across all registered user accounts.
- Required field.
- Display validation errors if the NIP contains invalid characters, does not meet the required length, or already exists.

### B. Nama Lengkap (`nama`)

- Input type: Text.
- Accept the user's full name.
- Required field.

### C. Role (`role`)

- Input type: Dropdown/Select.
- Available options:
  - `superadmin`
  - `staff_admin`
- Required field.

### D. Password (`password`)

- Input type: Password.
- Required when creating a new account.
- Include a show/hide password toggle.

### E. Password Confirmation (`password_confirmation`)

- Input type: Password.
- Must match the Password field.
- Include a show/hide password toggle.
- Display a validation message if both passwords do not match.
- Use this field only for validation. Do not store it in the database.

### F. Satuan Kerja (`id_satker`)

- Input type: Searchable Dropdown/Select.
- Retrieve available options directly from the `tmst_satker` database table.
- Use `IdSatker` as the stored value.
- Display `NamaSatker` as the option label.
- Allow administrators to search for a specific Satuan Kerja.

### G. Level Satker (`level_satker`)

- Automatically retrieve the value from `tmst_satker.LevelSatker` based on the selected `id_satker`.
- Display the retrieved value as a read-only field.
- Do not allow manual editing.
- Automatically update the displayed value whenever the selected Satuan Kerja changes.
- Store the corresponding value in the user record if the existing database schema supports this field.

### H. Access All (`access_all`)

- Input type: Checkbox or Toggle Switch.
- Available states:
  - Ya (`true` / `1`): The user has access to all Satuan Kerja.
  - Tidak (`false` / `0`): The user only has access to the selected Satuan Kerja.
- Default value: Tidak (`false`).
- Ensure the value is correctly stored in the database.

### I. Status Akun (`is_active`)

- Input type: Checkbox or Toggle Switch.
- Available states:
  - Aktif (`1`)
  - Tidak Aktif (`0`)
- Default value: Aktif (`1`).
- Ensure the value is correctly stored in the database.

## 3. Form Layout

Organize the form into three logical sections.

**Informasi Pengguna**
- NIP
- Nama Lengkap
- Role

**Informasi Akun**
- Password
- Password Confirmation
- Status Akun

**Informasi Satuan Kerja**
- Satuan Kerja
- Level Satker
- Access All

Design requirements:

- Use a clean two-column layout where appropriate.
- On smaller screens, switch to a single-column layout.
- Use clear field labels and validation messages.
- Maintain consistent spacing and alignment.

At the bottom of the form, provide:

- **Simpan:** Submit the form and create the user account in the database.
- **Batal:** Return to the User Management page without saving.

## 4. Backend Integration & Database Persistence

Implement the complete Create User functionality using the existing Laravel backend and actual database connection.

The form must not be limited to frontend UI, mock data, or simulated API responses.

When the administrator clicks the **Simpan** button, the application must:

1. Send the submitted form data to the Laravel backend through a dedicated API endpoint or existing application route.
2. Validate all submitted fields on the backend.
3. Check whether the NIP already exists in the user table. Reject duplicate NIP values.
4. Validate that the selected `id_satker` exists in `tmst_satker`.
5. Retrieve `LevelSatker` from `tmst_satker` based on the submitted `id_satker`.
6. Store the user account directly in the actual database.
7. Hash the password securely using Laravel's hashing mechanism before storing it.
8. Never store plain-text passwords.
9. Do not store `password_confirmation` in the database.
10. Save `access_all` and `is_active` according to the submitted values.
11. Return an appropriate success or error response to the frontend.
12. Refresh the User Management table after successful account creation so the newly created account appears immediately.

### Laravel Implementation

Implement the necessary backend components:

- Routes for retrieving user records and creating new users.
- Controller for handling user management operations.
- Backend validation using Laravel validation rules.
- Database queries or Eloquent models based on the existing project structure.
- Proper password hashing.
- Database transactions when necessary.
- Appropriate HTTP status codes and JSON responses if using REST API architecture.

Use the existing Laravel project structure and coding conventions. Do not introduce unnecessary architectural changes.

## 5. Database Requirements

Before implementing database insertion, inspect the existing database schema and identify the appropriate user table.

Important requirements:

- Use the existing user table. Do not create a new user table if an appropriate table already exists.
- Use the existing database connection and Laravel configuration.
- Use `tmst_satker` as the reference table for Satuan Kerja.
- Map `id_satker` to `tmst_satker.IdSatker`.
- Retrieve `level_satker` from `tmst_satker.LevelSatker`.
- Ensure inserted values match the actual database column names and data types.
- Verify whether the existing user table contains all required fields.
- If a required field does not exist, identify the schema limitation before proposing any database migration.
- Do not arbitrarily rename, delete, or modify existing database columns.
- Do not modify or delete existing records.
- Use database transactions when necessary to maintain data consistency.

## 6. Validation and User Experience

Implement the following behaviors:

- All required fields must be validated before submission.
- NIP must contain only numeric characters and be between 8 and 18 digits.
- NIP must be unique.
- Password and Password Confirmation must match.
- Level Satker must update automatically based on the selected Satuan Kerja.
- Access All must correctly represent the selected access scope.
- Account status must default to Aktif.
- Show loading indicators during submission.
- Prevent duplicate submissions while processing.
- Display success notifications when an account is successfully created.
- Display clear validation messages when submission fails.
- Preserve the entered form data when validation fails, where appropriate.

## 7. Access Control and Security

- Do not create a public registration page.
- User account creation must only be available through the authenticated administrator dashboard.
- Only authorized administrators can access the User Management and Add User pages.
- Enforce authorization on the backend, not only by hiding frontend menus or buttons.
- Apply secure password hashing.
- Validate and sanitize incoming data.
- Protect existing authentication and authorization mechanisms.
- Do not expose sensitive user information in API responses.

## 8. Design Requirements

- Maintain a professional, modern, and formal administrative dashboard design.
- Follow the existing application's visual identity.
- Use consistent form controls, buttons, dropdowns, tables, and spacing.
- Make the interface intuitive and easy to use.
- Use Indonesian labels for all visible UI elements.
- Ensure both pages are responsive and accessible.

## 9. Implementation Constraints

- Do not modify unrelated existing menus, modules, or application functionality.
- Keep the User Management page and Add User page as separate pages/routes.
- Use the existing backend API and database integration where available.
- Do not use static or dummy data for user records or Satuan Kerja options.
- Do not simulate successful account creation.
- Ensure that all submitted data is actually persisted in the database.
- Follow the existing Laravel project conventions and database architecture.
- Reuse existing components and services whenever possible.

## 10. Expected Result

After implementation:

1. A new **User** menu appears in the sidebar.
2. The User page displays actual user records from the database.
3. The administrator can navigate to a separate Add User page.
4. The administrator can fill in all required user account information.
5. The Satuan Kerja dropdown retrieves actual data from `tmst_satker`.
6. Level Satker is automatically populated based on the selected Satuan Kerja.
7. The administrator can configure Access All and account status.
8. Clicking Simpan creates a real user record in the existing database.
9. The newly created account immediately appears in the User Management table.
10. All existing authentication, authorization, and application functionality remain intact.

**Important:** Implement the complete functionality from frontend to backend and database. Do not stop after creating the UI. Verify the actual database insertion and ensure that the created user record contains the correct values.