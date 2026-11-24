# FindIt Navigation Update

The user and admin workspaces now use a modern collapsible sidebar.

## Desktop
- A full sidebar appears on the left.
- The collapse control switches between expanded navigation (icons + labels) and compact icon-only navigation.
- The expanded/collapsed preference is saved in the browser using localStorage.
- The current page is highlighted.

## Mobile and tablet
- The sidebar becomes an off-canvas drawer.
- Use the menu button above the page content to open it.
- Tap the backdrop or a navigation link to close it.

## Files updated
- `includes/header.php`
- `assets/css/style.css`
- `assets/js/app.js`

No database changes are required for this navigation update.
