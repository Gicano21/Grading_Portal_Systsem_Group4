# Views

Views are organized by their responsibility:

- `layouts/` - full-page templates.
- `partials/` - reusable navigation, footer, and form fragments.
- `components/` - reusable feature views shared by multiple roles.
- `auth/` - authentication pages.
- `admin/`, `instructor/`, `registrar/`, `student/` - role-specific pages.
- `pages/` - standalone or legacy pages.
- `errors/` - framework-generated error pages.

Use lowercase, slash-separated paths in controllers and view includes:

```php
return view('registrar/index');
<?= $this->extend('layouts/portal') ?>
<?= $this->include('partials/admin_record_fields') ?>
```
