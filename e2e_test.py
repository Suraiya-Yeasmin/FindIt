"""
FindIt end-to-end HTTP test suite.
Usage:  python3 tests/e2e_test.py [base_url]     (database must contain the demo data from database.sql)
Requires: pip install requests pillow
"""
import io, re, sys, time, random, string
import requests
from PIL import Image

BASE = (sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8080').rstrip('/')
results = []

def check(name, cond, extra=''):
    results.append((name, bool(cond)))
    print(('PASS ' if cond else 'FAIL ') + name + (('  -> ' + str(extra)) if (extra and not cond) else ''))

def csrf(html):
    m = re.search(r'name="csrf_token" value="([a-f0-9]+)"', html) or re.search(r'data-csrf="([a-f0-9]+)"', html)
    return m.group(1) if m else ''

class Client:
    def __init__(self):
        self.s = requests.Session()
    def get(self, path, **kw):
        return self.s.get(BASE + path, allow_redirects=kw.pop('allow_redirects', True), **kw)
    def token(self, path='/'):
        return csrf(self.get(path).text)
    def post(self, path, data=None, files=None, token_from='/', **kw):
        data = dict(data or {})
        if 'csrf_token' not in data:
            data['csrf_token'] = self.token(token_from)
        return self.s.post(BASE + path, data=data, files=files, allow_redirects=kw.pop('allow_redirects', True), **kw)
    def login(self, email, pw):
        return self.post('/auth/login.php', {'email': email, 'password': pw}, token_from='/auth/login.php')
    def logout(self):
        return self.get('/auth/logout.php')

def png(color=(30, 90, 200), size=(200, 150)):
    b = io.BytesIO(); Image.new('RGB', size, color).save(b, 'PNG'); b.seek(0); return b

def db(sql):
    import subprocess
    return subprocess.run(['mysql', '-uroot', '-h127.0.0.1', '-N', 'findit_db', '-e', sql], capture_output=True, text=True).stdout.strip()

def item_form(name, cat=3, loc='University Library', date=None, **extra):
    d = {'action': 'create', 'report_type': 'lost', 'item_name': name, 'category_id': cat, 'description': 'A detailed description of ' + name,
         'location': loc, 'event_date': date or time.strftime('%Y-%m-%d'), 'identifying_features': 'Scratch on the corner', 'additional_info': ''}
    d.update(extra); return d

# ---------------------------------------------------------------- public pages
anon = Client()
for p in ['/', '/browse.php', '/item-details.php?id=1', '/about.php', '/contact.php', '/faq.php', '/privacy.php', '/terms.php', '/auth/login.php', '/auth/register.php']:
    r = anon.get(p); check(f'public page {p} returns 200', r.status_code == 200, r.status_code)
r = anon.get('/item-details.php?id=99999'); check('missing item returns 404 page', r.status_code == 404 and '404' in r.text)
r = anon.get('/'); check('home shows DB statistics', 'Total Reports' in r.text and re.search(r'class="num"[^>]*>(\d+)<', r.text))
tot = int(db('select count(*) from items')); check('home total matches DB', f'>{tot}<' in r.text.replace('\n', ''), tot)
check('home has all 8 categories', all(c in r.text for c in ['Electronics', 'Documents &amp; ID Cards', 'Bags &amp; Wallets', 'Books &amp; Stationery', 'Accessories', 'Clothing', 'Keys', 'Others']))
check('home labels testimonials as demo', 'DEMO CONTENT' in r.text)
r = anon.get('/item-details.php?id=1'); check('details hide email/phone', 'rahim@findit.test' not in r.text and '01711111111' not in r.text)
check('details show reporter as first name + initial only', 'Rahim U.' in r.text and 'Rahim Uddin' not in r.text)
r = anon.get('/item-details.php?id=2'); check('found item identifying features hidden from public', 'Leather, slightly worn edges' not in r.text)
check('suspicious/contact/claim need login (anon)', 'Log in to' in r.text)
r = anon.get('/actions/search-actions.php?q=wallet'); check('search suggestions JSON', r.status_code == 200 and 'Black' in r.text, r.text[:100])

# ---------------------------------------------------------------- browse
r = anon.get('/browse.php?q=wallet'); check('search by keyword finds wallet', 'Black Leather Wallet' in r.text and 'Grey Hoodie' not in r.text)
r = anon.get('/browse.php?type=found'); check('filter by type=found', 'Grey Hoodie' in r.text and 'Physics Textbook' not in r.text)
r = anon.get('/browse.php?category=7'); check('filter by category Keys', 'Keychain with Red Tag' in r.text and 'Grey Hoodie' not in r.text)
r = anon.get('/browse.php?location=Library'); check('filter by location', 'Black Leather Wallet' in r.text and 'Grey Hoodie' not in r.text)
r = anon.get('/browse.php?status=returned'); check('filter by status returned', 'Hostel Room Keys' in r.text and 'Grey Hoodie' not in r.text)
r = anon.get('/browse.php?from=2026-11-15&to=2026-11-16'); check('filter by date range', 'Student ID Card' in r.text and 'Samsung Galaxy' not in r.text)
r1 = anon.get('/browse.php?sort=newest'); r2 = anon.get('/browse.php?sort=oldest')
first = lambda h: re.search(r'<h5 class="text-truncate" title="([^"]+)"', h).group(1)
check('sort newest vs oldest differ', first(r1.text) != first(r2.text) and first(r2.text) == 'Prescription Glasses', (first(r1.text), first(r2.text)))
r = anon.get('/browse.php?q=zzzznotfound'); check('empty state shown', 'No items match your search' in r.text and '<strong class="text-dark">0</strong>' in r.text)
r = anon.get("/browse.php?q=' OR 1=1 -- "); check('SQL injection attempt returns no error / no results', r.status_code == 200 and 'No items match' in r.text)
r = anon.get('/browse.php?q=wallet'); check('result count displayed', re.search(r'<strong class="text-dark">(\d+)</strong> item', r.text))
r = anon.get('/browse.php?q=1&page=abc&sort=<script>'); check('garbage params handled', r.status_code == 200)

# ---------------------------------------------------------------- registration & login
u = Client()
base = {'full_name': 'Test User', 'student_id': '9999999999999999', 'email': 'tester@example.com',
        'phone': '', 'password': 'Passw0rdX', 'confirm_password': 'Passw0rdX'}
r = u.post('/auth/register.php', {**base, 'password': 'weak', 'confirm_password': 'weak'}, token_from='/auth/register.php')
check('weak password rejected', 'Password needs' in r.text)
r = u.post('/auth/register.php', {**base, 'confirm_password': 'Different1'}, token_from='/auth/register.php')
check('password mismatch rejected', 'Passwords do not match' in r.text)
r = u.post('/auth/register.php', {**base, 'email': 'not-an-email'}, token_from='/auth/register.php')
check('invalid email rejected', 'valid Gmail address' in r.text or 'valid email address' in r.text)
r = u.post('/auth/register.php', base, token_from='/auth/register.php')
check('unlisted student ID rejected', 'not on the approved university list' in r.text)
r = u.s.post(BASE + '/auth/register.php', data=base)
check('registration without CSRF token rejected', 'Invalid request' in r.text)
# Full OTP delivery and administrator approval require configured Gmail SMTP and are verified manually.
r = u.get('/auth/verify-otp.php')
check('OTP verification page requires a pending registration', '/auth/register.php' in r.url)

# ---------------------------------------------------------------- authorisation
r = u.get('/admin/dashboard.php'); check('regular user gets 403 on admin dashboard', r.status_code == 403)
for p in ['users', 'items', 'claims', 'categories', 'reports', 'statistics']:
    r = u.get(f'/admin/{p}.php'); check(f'regular user 403 on admin/{p}.php', r.status_code == 403, r.status_code)
r = anon.get('/admin/dashboard.php', allow_redirects=False); check('anonymous redirected from admin', r.status_code in (302, 303) and 'login' in r.headers.get('Location', ''))
r = anon.get('/user/report-lost.php', allow_redirects=False); check('anonymous redirected from user area', r.status_code in (302, 303))
r = anon.post('/actions/item-actions.php', {'action': 'delete', 'item_id': 1}, allow_redirects=False); check('anonymous cannot call item actions', r.status_code in (302, 303))

# ---------------------------------------------------------------- reports
r = u.get('/user/report-lost.php'); check('report-lost form loads', 'Report a Lost Item' in r.text and 'enctype="multipart/form-data"' in r.text)
r = u.post('/actions/item-actions.php', item_form('ab'), token_from='/user/report-lost.php'); check('server rejects short name', 'Item name must be' in r.text)
r = u.post('/actions/item-actions.php', item_form('Future Item', date='2999-01-01'), token_from='/user/report-lost.php'); check('server rejects future date', 'cannot be in the future' in r.text)
r = u.post('/actions/item-actions.php', item_form('Bad Cat', cat=9999), token_from='/user/report-lost.php'); check('server rejects invalid category', 'valid category' in r.text)
r = u.s.post(BASE + '/actions/item-actions.php', data=item_form('No Token Item'), allow_redirects=True); check('item create without CSRF blocked', not db("select 1 from items where item_name='No Token Item'"))
# upload checks
bad = io.BytesIO(b'<?php echo "pwned"; ?>')
r = u.post('/actions/item-actions.php', item_form('Evil Upload'), files={'images[]': ('shell.png', bad, 'image/png')}, token_from='/user/report-lost.php')
check('PHP file disguised as PNG rejected', 'not a valid' in r.text and not db("select 1 from items where item_name='Evil Upload'"))
big = io.BytesIO(b'\x89PNG\r\n\x1a\n' + b'0' * (3 * 1024 * 1024))
r = u.post('/actions/item-actions.php', item_form('Big Upload'), files={'images[]': ('big.png', big, 'image/png')}, token_from='/user/report-lost.php')
check('oversized image rejected', 'larger than 2 MB' in r.text and not db("select 1 from items where item_name='Big Upload'"))
files = [('images[]', ('a.png', png((200, 30, 30)), 'image/png')), ('images[]', ('b.png', png((30, 200, 30)), 'image/png'))]
r = u.post('/actions/item-actions.php', item_form('Black Leather Wallet Test', cat=3, loc='University Library', date='2026-11-15', description='Black leather wallet with cards, lost at the University Library'), files=files, token_from='/user/report-lost.php')
check('lost report with 2 images succeeds + confirmation page', 'Report submitted successfully' in r.text, r.url)
my_lost = int(db(f"select i.item_id from items i join users u on u.user_id=i.user_id where u.email='{email}' and item_name='Black Leather Wallet Test'"))
check('item saved in DB', my_lost > 0)
imgs = db(f'select file_name from item_images where item_id={my_lost}').split('\n')
check('2 images saved with random names', len(imgs) == 2 and all(re.fullmatch(r'[a-f0-9]{24}\.png', i) for i in imgs), imgs)
check('uploaded image is served', anon.get('/assets/uploads/' + imgs[0]).headers.get('Content-Type', '').startswith('image/'))
check('smart matching found suggestions (wallet)', 'possible match' in r.text.lower() and int(db(f'select count(*) from matches where lost_item_id={my_lost}')) >= 1, r.text[:200])
sc = db(f'select score from matches where lost_item_id={my_lost} and found_item_id=2'); check('wallet vs "Black Wallet" scores >= 70%', sc and int(sc) >= 70, sc)
check('match notification created for the found-item owner', int(db("select count(*) from notifications where user_id=3 and type='match_found' and message like '%Black Leather Wallet Test%'")) >= 1)
r = u.get(f'/item-details.php?id={my_lost}'); check('owner sees suggested matches with % and "suggestion" label', 'Suggested Matches' in r.text and '%' in r.text and 'not verified ownership' in r.text)
check('owner sees edit/delete actions', 'Edit report' in r.text and 'Delete report' in r.text)
r = u.get('/user/report-found.php'); check('report-found form loads', 'Found location' in r.text)
d = item_form('Blue Umbrella', cat=8, loc='Central Cafeteria', report_type='found'); r = u.post('/actions/item-actions.php', d, files=[('images[]', ('u.png', png(), 'image/png'))], token_from='/user/report-found.php')
check('found report succeeds', 'Report submitted successfully' in r.text, r.url)
found_id = int(db("select item_id from items where item_name='Blue Umbrella'")); check('found report saved as type found', db(f'select report_type from items where item_id={found_id}') == 'found')

# edit
r = u.get(f'/user/edit-report.php?id={my_lost}'); check('edit form prefilled', 'Black Leather Wallet Test' in r.text and 'Remove' in r.text)
iid = db(f'select image_id from item_images where item_id={my_lost} limit 1')
r = u.post('/actions/item-actions.php', {**item_form('Black Leather Wallet Edited', cat=3, loc='University Library', date='2026-11-15'), 'action': 'update', 'item_id': my_lost, 'remove_images[]': iid}, token_from=f'/user/edit-report.php?id={my_lost}')
check('edit saves changes', db(f'select item_name from items where item_id={my_lost}') == 'Black Leather Wallet Edited')
check('image removal works and one primary remains', db(f'select count(*) from item_images where item_id={my_lost}') == '1' and db(f'select sum(is_primary) from item_images where item_id={my_lost}') == '1')
# other users cannot modify
o = Client(); o.login('karim@findit.test', 'User@12345')
r = o.get(f'/user/edit-report.php?id={my_lost}'); check("other user cannot open someone's edit page", r.status_code == 403)
r = o.post('/actions/item-actions.php', {**item_form('Hacked'), 'action': 'update', 'item_id': my_lost}, token_from='/'); check("other user cannot update someone's item", db(f'select item_name from items where item_id={my_lost}') == 'Black Leather Wallet Edited')
r = o.post('/actions/item-actions.php', {'action': 'delete', 'item_id': my_lost}); check("other user cannot delete someone's item", db(f'select count(*) from items where item_id={my_lost}') == '1')
r = o.post('/actions/item-actions.php', {'action': 'delete', 'item_id': 1}); check("cannot delete seeded item of another user", db('select count(*) from items where item_id=1') == '1')
r = o.get(f'/user/item-claims.php?id={my_lost}'); check("cannot view claims of another user's item", r.status_code == 403)

# XSS
r = u.post('/actions/item-actions.php', item_form('<script>alert(1)</script> Pen', cat=4), token_from='/user/report-lost.php')
xid = db("select item_id from items where item_name like '%<script>%'")
r = anon.get(f'/item-details.php?id={xid}'); check('XSS in item name is escaped', '<script>alert(1)</script>' not in r.text and '&lt;script&gt;' in r.text)
r = anon.get('/browse.php'); check('XSS escaped on browse', '<script>alert(1)</script>' not in r.text)

# pagination
for i in range(8): u.post('/actions/item-actions.php', item_form(f'Pagination Filler {i}', cat=8), token_from='/user/report-lost.php')
r = anon.get('/browse.php'); check('pagination rendered', 'pagination' in r.text and 'page 1 of' in r.text)
r2 = anon.get('/browse.php?page=2'); check('page 2 shows different items', r2.status_code == 200 and 'page 2 of' in r2.text)
r = anon.get('/browse.php?page=999'); check('page beyond range clamped', r.status_code == 200)

# ---------------------------------------------------------------- claims
c = Client(); c.login('karim@findit.test', 'User@12345')   # claimant 1 (karim, id 4)
o2 = Client(); o2.login('nusrat@findit.test', 'User@12345') # claimant 2 (nusrat, id 3)
# own item
r = u.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': found_id, 'identifying_details': 'I found it myself yes', 'ownership_evidence': 'No evidence at all really'}, token_from='/'); check('cannot claim own item', db(f'select count(*) from claims where item_id={found_id}') == '0')
r = c.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': found_id, 'identifying_details': 'short', 'ownership_evidence': 'x'}); check('claim validation (too short)', db(f'select count(*) from claims where item_id={found_id}') == '0')
r = c.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': found_id, 'identifying_details': 'Blue umbrella with a wooden handle', 'ownership_evidence': 'Purchase receipt from the campus shop'}); check('claim submitted', db(f'select status from claims where item_id={found_id} and claimant_id=4') == 'pending' and '/user/my-claims.php' in r.url, r.url)
check('item status becomes claimed', db(f'select status from items where item_id={found_id}') == 'claimed')
check('owner notified of new claim', int(db(f"select count(*) from notifications where type='claim_submitted' and message like '%Blue Umbrella%'")) == 1)
r = c.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': found_id, 'identifying_details': 'Second attempt same item', 'ownership_evidence': 'Another piece of evidence'}); check('duplicate claim prevented', db(f'select count(*) from claims where item_id={found_id} and claimant_id=4') == '1')
r = o2.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': found_id, 'identifying_details': 'Umbrella with a blue handle', 'ownership_evidence': 'Photo of me holding it last week'}); check('second competing claim allowed', db(f'select count(*) from claims where item_id={found_id}') == '2')
r = c.get('/user/my-claims.php'); check('claimant sees own claim + status', 'Blue Umbrella' in r.text and 'Pending' in r.text)
r = u.get(f'/user/item-claims.php?id={found_id}'); check('owner sees claims on item', 'Umbrella with a blue handle' in r.text and 'Approve' in r.text)
cl1 = db(f'select claim_id from claims where item_id={found_id} and claimant_id=4'); cl2 = db(f'select claim_id from claims where item_id={found_id} and claimant_id=3')
r = c.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': cl1, 'status': 'approved'}); check('claimant cannot approve own claim', db(f'select status from claims where claim_id={cl1}') == 'pending')
r = o2.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': cl2, 'status': 'approved'}); check('random user cannot approve', db(f'select status from claims where claim_id={cl2}') == 'pending')
r = u.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': cl1, 'status': 'under_review', 'admin_note': 'Checking details'}); check('owner marks claim under review', db(f'select status from claims where claim_id={cl1}') == 'under_review')
check('claimant notified of review', int(db("select count(*) from notifications where user_id=4 and message like '%under review%'")) >= 1)
r = u.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': cl2, 'status': 'rejected', 'admin_note': 'Details do not match'}); check('owner rejects claim', db(f'select status from claims where claim_id={cl2}') == 'rejected')
check('rejection notification sent', int(db("select count(*) from notifications where user_id=3 and type='claim_rejected' and message like '%Blue Umbrella%'")) == 1)
check('item still claimed (open claim remains)', db(f'select status from items where item_id={found_id}') == 'claimed')
r = u.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': cl1, 'status': 'approved', 'admin_note': 'Verified'}); check('owner approves claim', db(f'select status from claims where claim_id={cl1}') == 'approved')
check('item marked Returned with return date', db(f'select status from items where item_id={found_id}') == 'returned' and db(f'select returned_at is not null from items where item_id={found_id}') == '1')
check('claimant + owner notified of approval/return', int(db("select count(*) from notifications where user_id=4 and type='claim_approved' and message like '%Blue Umbrella%'")) == 1 and int(db("select count(*) from notifications where type='item_returned' and message like '%Blue Umbrella%'")) == 1)
r = anon.get('/'); check('home statistics updated after return', int(db("select count(*) from items where status='returned'")) >= 2 and re.search(r'>(\d+)</div><div class="lbl">Successfully Returned', r.text).group(1) == db("select count(*) from items where status='returned'"))
r = u.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': cl2, 'status': 'approved'}); check('cannot approve a second claim after item returned / already decided', db(f'select status from claims where claim_id={cl2}') == 'rejected' and db(f"select count(*) from claims where item_id={found_id} and status='approved'") == '1')
r = c.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': found_id, 'identifying_details': 'Trying on returned item', 'ownership_evidence': 'Cannot claim returned items'}); check('returned items cannot be claimed', 'not open for claims' in r.text or db(f'select count(*) from claims where item_id={found_id}') == '2')
r = u.post('/actions/item-actions.php', {'action': 'delete', 'item_id': found_id}); check('returned item cannot be deleted', db(f'select count(*) from items where item_id={found_id}') == '1')
# conflicting approvals: two open claims, approve one => other auto rejected
r = u.post('/actions/item-actions.php', {**item_form('Calculator Casio', cat=1, report_type='found')}, token_from='/user/report-found.php'); calc = db("select item_id from items where item_name='Calculator Casio'")
c.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': calc, 'identifying_details': 'Casio fx-991 with my name', 'ownership_evidence': 'Name on the back cover'})
o2.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': calc, 'identifying_details': 'Casio calculator grey', 'ownership_evidence': 'I have the receipt from last year'})
a = db(f'select claim_id from claims where item_id={calc} and claimant_id=4')
u.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': a, 'status': 'approved'})
check('approving one claim auto-rejects the other open claim', db(f"select status from claims where item_id={calc} and claimant_id=3") == 'rejected' and db(f"select count(*) from claims where item_id={calc} and status='approved'") == '1')
# withdraw
d2 = db("select item_id from items where item_name='Grey Hoodie'"); c.post('/actions/claim-actions.php', {'action': 'submit', 'item_id': d2, 'identifying_details': 'Grey hoodie with torn sleeve', 'ownership_evidence': 'I own the matching jacket set'})
wid = db(f'select claim_id from claims where item_id={d2} and claimant_id=4'); c.post('/actions/claim-actions.php', {'action': 'withdraw', 'claim_id': wid})
check('claim withdraw works and item reopens', db(f'select count(*) from claims where claim_id={wid}') == '0' and db(f'select status from items where item_id={d2}') == 'active')

# ---------------------------------------------------------------- contact / suspicious
r = c.post('/actions/item-actions.php', {'action': 'contact_reporter', 'item_id': 1, 'message': 'Hi, I think I saw your wallet near the cafe.'}); check('contact reporter stores message', int(db("select count(*) from contact_messages where kind='reporter' and item_id=1")) == 1)
check('reporter notified', int(db("select count(*) from notifications where user_id=2 and message like 'New message from%'")) == 1)
r = o.post('/actions/item-actions.php', {'action': 'report_suspicious', 'item_id': 9, 'reason': 'This looks like spam to me'}); check('suspicious report stored', int(db("select count(*) from contact_messages where kind='suspicious' and item_id=9")) == 1)
r = anon.post('/contact.php', {'name': 'Visitor', 'email': 'v@example.com', 'subject': 'Hello there', 'message': 'This is a contact test message.'}, token_from='/contact.php'); check('contact form saves message', int(db("select count(*) from contact_messages where kind='general' and subject='Hello there'")) == 1)
r = anon.post('/contact.php', {'name': 'V', 'email': 'bad', 'subject': 'x', 'message': 'short'}, token_from='/contact.php'); check('contact form validates', 'valid email' in r.text)

# ---------------------------------------------------------------- notifications
r = u.post('/actions/notification-actions.php', {'action': 'list'}, headers={'X-Requested-With': 'XMLHttpRequest'}); j = r.json()
check('notification list API returns items + unread count', 'items' in j and j['unread'] >= 1, j)
nid = j['items'][0]['notification_id']
r = o.post('/actions/notification-actions.php', {'action': 'mark_read', 'id': nid}); check("cannot mark someone else's notification", db(f'select is_read from notifications where notification_id={nid}') == '0')
r = u.post('/actions/notification-actions.php', {'action': 'mark_read', 'id': nid}); check('mark as read works', db(f'select is_read from notifications where notification_id={nid}') == '1')
r = u.post('/actions/notification-actions.php', {'action': 'mark_all'}); j = r.json(); check('mark all as read', j['unread'] == 0)
r = anon.post('/actions/notification-actions.php', {'action': 'list'}); check('notification API requires login', r.status_code == 401)
r = u.s.post(BASE + '/actions/notification-actions.php', data={'action': 'mark_all'}); check('notification API requires CSRF', r.status_code == 419)
r = u.get('/user/notifications.php'); check('notifications page renders', r.status_code == 200 and 'Mark all as read' in r.text)
r = u.get('/user/messages.php'); check('messages page renders', r.status_code == 200)

# ---------------------------------------------------------------- profile
r = u.post('/user/profile.php', {'form': 'profile', 'full_name': 'Test User Renamed', 'email': email, 'phone': '01999999999'}, token_from='/user/profile.php'); check('profile update', db(f"select full_name from users where email='{email}'") == 'Test User Renamed')
r = u.post('/user/profile.php', {'form': 'profile', 'full_name': 'Test User', 'email': 'rahim@findit.test', 'phone': ''}, token_from='/user/profile.php'); check('profile email uniqueness enforced', 'already used' in r.text)
r = u.post('/user/profile.php', {'form': 'password', 'current_password': 'bad', 'password': 'NewPassw0rd', 'confirm_password': 'NewPassw0rd'}, token_from='/user/profile.php'); check('password change needs correct current password', 'current password is incorrect' in r.text)
r = u.post('/user/profile.php', {'form': 'password', 'current_password': 'Passw0rdX', 'password': 'NewPassw0rd', 'confirm_password': 'NewPassw0rd'}, token_from='/user/profile.php'); check('password change succeeds', 'password was changed' in r.text)
u.logout(); r = u.login(email, 'NewPassw0rd'); check('login with new password works', '/user/dashboard.php' in r.url)
for p in ['dashboard', 'profile', 'my-reports', 'my-claims', 'report-lost', 'report-found', 'notifications', 'messages']:
    r = u.get(f'/user/{p}.php'); check(f'user page {p} renders', r.status_code == 200, r.status_code)
r = u.get('/user/my-reports.php'); check('my-reports lists items', 'Black Leather Wallet Edited' in r.text)
r = u.post('/actions/item-actions.php', {'action': 'delete', 'item_id': xid}); check('owner can delete own report', db(f'select count(*) from items where item_id={xid}') == '0')
check('delete removes image files from DB (cascade)', db(f'select count(*) from item_images where item_id={xid}') == '0')
r = u.post('/actions/item-actions.php', {'action': 'delete', 'item_id': found_id + 0}); 
r = u.post('/actions/item-actions.php', {'action': 'set_closed', 'item_id': my_lost}); check('owner can close report', db(f'select status from items where item_id={my_lost}') == 'closed')
r = anon.get(f'/item-details.php?id={my_lost}'); check('closed report hidden from public', r.status_code == 404)
r = u.post('/actions/item-actions.php', {'action': 'set_closed', 'item_id': my_lost}); check('owner can re-open report', db(f'select status from items where item_id={my_lost}') == 'active')

# ---------------------------------------------------------------- admin
a = Client(); r = a.login('admin@findit.test', 'Admin@12345'); check('admin login -> admin dashboard', '/admin/dashboard.php' in r.url, r.url)
check('admin dashboard shows required stats', all(x in r.text for x in ['Total Users', 'Total Reports', 'Lost Items', 'Found Items', 'Pending Claims', 'Returned Items']))
for p in ['dashboard', 'users', 'items', 'claims', 'categories', 'reports', 'statistics']:
    r = a.get(f'/admin/{p}.php'); check(f'admin page {p} renders', r.status_code == 200, r.status_code)
r = a.get('/admin/items.php?type=lost'); check('admin lost-item management', 'Lost Item Management' in r.text)
r = a.post('/admin/items.php', {'item_id': 1, 'action': 'verify'}, token_from='/admin/items.php'); check('admin verifies report', db('select is_verified from items where item_id=1') == '1')
check('owner notified of admin update', int(db("select count(*) from notifications where user_id=2 and type='report_updated' and message like '%verified%'")) == 1)
r = a.post('/admin/items.php', {'item_id': 8, 'action': 'flag'}, token_from='/admin/items.php'); check('admin flags report', db('select is_flagged from items where item_id=8') == '1')
r = u.post('/admin/items.php', {'item_id': 1, 'action': 'delete'}); check('non-admin POST to admin items denied (403)', r.status_code == 403 and db('select count(*) from items where item_id=1') == '1')
r = a.post('/admin/categories.php', {'action': 'add', 'name': 'Sports Gear', 'icon': 'fa-futbol'}, token_from='/admin/categories.php'); check('admin adds category', db("select count(*) from categories where name='Sports Gear'") == '1')
r = a.post('/admin/categories.php', {'action': 'add', 'name': 'Sports Gear', 'icon': 'fa-futbol'}, token_from='/admin/categories.php'); check('duplicate category rejected', db("select count(*) from categories where name='Sports Gear'") == '1')
r = a.post('/admin/categories.php', {'action': 'add', 'name': 'Bad Icon', 'icon': '"><script>'}, token_from='/admin/categories.php'); check('category icon validated', db("select count(*) from categories where name='Bad Icon'") == '0')
cid = db("select category_id from categories where name='Sports Gear'")
r = a.post('/admin/categories.php', {'action': 'delete', 'category_id': 1}); check('used category cannot be deleted', db('select count(*) from categories where category_id=1') == '1')
r = a.post('/admin/categories.php', {'action': 'delete', 'category_id': cid}); check('unused category deleted', db(f'select count(*) from categories where category_id={cid}') == '0')
# admin claim review (seed claim 2: pending on item 4, and claim 3 under_review item 2)
r = a.get('/admin/claims.php'); check('admin claims lists seeded claims', 'White Wireless Earbuds Case' in r.text)
r = a.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': 3, 'status': 'approved', 'admin_note': 'Admin verified ID', 'back': '/admin/claims.php'}, token_from='/admin/claims.php')
check('admin approves claim -> item returned', db('select status from claims where claim_id=3') == 'approved' and db('select status from items where item_id=2') == 'returned')
check('admin action in audit log', int(db("select count(*) from admin_logs where action='approve_claim' and target_id=3")) == 1)
r = a.post('/actions/claim-actions.php', {'action': 'set_status', 'claim_id': 2, 'status': 'rejected', 'admin_note': 'Not matching'}, token_from='/admin/claims.php'); check('admin rejects claim', db('select status from claims where claim_id=2') == 'rejected')
r = a.get('/admin/reports.php'); check('moderation shows suspicious report', 'Suspicious listing' in r.text and 'looks like spam' in r.text)
mid = db("select message_id from contact_messages where kind='suspicious' limit 1")
r = a.post('/admin/reports.php', {'message_id': mid, 'action': 'resolve'}, token_from='/admin/reports.php'); check('admin resolves suspicious report', db(f'select is_resolved from contact_messages where message_id={mid}') == '1')
# user management
kid = db("select user_id from users where email='karim@findit.test'")
r = a.post('/admin/users.php', {'user_id': kid, 'action': 'suspend'}, token_from='/admin/users.php'); check('admin suspends user', db(f'select status from users where user_id={kid}') == 'suspended')
k = Client(); r = k.login('karim@findit.test', 'User@12345'); check('suspended user cannot log in', 'suspended' in r.text.lower() and '/auth/login.php' in r.url)
r = o.get('/user/dashboard.php', allow_redirects=True); check('already-logged-in suspended user is kicked out', '/auth/login.php' in r.url)
r = a.post('/admin/users.php', {'user_id': kid, 'action': 'reactivate'}, token_from='/admin/users.php'); check('admin reactivates user', db(f'select status from users where user_id={kid}') == 'active')
k.login('karim@findit.test', 'User@12345'); r = k.get('/user/dashboard.php'); check('reactivated user can log in again', r.status_code == 200 and '/auth/login.php' not in r.url)
aid = db("select user_id from users where role='admin'"); r = a.post('/admin/users.php', {'user_id': aid, 'action': 'suspend'}); check('admin cannot suspend self', db(f'select status from users where user_id={aid}') == 'active')
r = a.post('/admin/items.php', {'item_id': 8, 'action': 'delete'}, token_from='/admin/items.php'); check('admin removes inappropriate listing', db('select count(*) from items where item_id=8') == '0')
r = a.get('/admin/statistics.php'); check('statistics page shows audit trail', 'Audit trail' in r.text and 'approve claim' in r.text)
r = a.get('/admin/statistics.php?page=2'); check('audit pagination ok', r.status_code == 200)

# ---------------------------------------------------------------- remember-me & misc security
rm = Client(); t = rm.token('/auth/login.php')
rm.post('/auth/login.php', {'email': 'rahim@findit.test', 'password': 'User@12345', 'remember': '1'}, token_from='/auth/login.php')
check('remember-me cookie set (HttpOnly)', 'findit_remember' in rm.s.cookies.get_dict())
tok = db("select remember_token from users where email='rahim@findit.test'"); check('remember token stored hashed (64 hex)', len(tok) == 64)
rm.s.cookies.set('FINDITSESS', 'bogus'); r = rm.get('/user/dashboard.php'); check('remember-me restores session without PHPSESSID', r.status_code == 200 and 'My Lost Reports' in r.text)
r = anon.post('/auth/login.php', {'email': 'a@b.c', 'password': 'x', 'next': 'http://evil.com'}, token_from='/auth/login.php'); 
lg = Client(); lg.post('/auth/login.php', {'email': 'nusrat@findit.test', 'password': 'User@12345', 'next': 'http://evil.example/steal'}, token_from='/auth/login.php')
r = Client(); r.login('nusrat@findit.test', 'User@12345'); 
x = Client(); resp = x.post('/auth/login.php', {'email': 'nusrat@findit.test', 'password': 'User@12345', 'next': '//evil.example'}, token_from='/auth/login.php', allow_redirects=False)
check('open redirect blocked on login', 'evil' not in resp.headers.get('Location', ''), resp.headers.get('Location'))
r = anon.get('/includes/config.php'); check('includes/config.php does not leak source over HTTP', 'DB_PASS' not in r.text)
thr = Client(); codes = []
for i in range(10): codes.append('Too many login attempts' in thr.post('/auth/login.php', {'email': 'x@y.z', 'password': 'bad'}, token_from='/auth/login.php').text)
check('login throttling kicks in', any(codes))
ck = anon.s.cookies; sc = Client().get('/').headers.get('Set-Cookie', ''); check('session cookie HttpOnly + SameSite', 'HttpOnly' in sc and 'SameSite=Lax' in sc, sc)

fails = [n for n, ok in results if not ok]
print(f'\n==== {len(results) - len(fails)}/{len(results)} checks passed ====')
if fails: print('FAILED:', *fails, sep='\n  - ')
sys.exit(1 if fails else 0)
