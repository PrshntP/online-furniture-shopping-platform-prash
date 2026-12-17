PRASH Furniture - new feature setup

Included:
- Homepage product search (uses existing shop.php?q= search).
- Receipt-printer animation and printable order receipt after successful checkout.
- Order confirmation email attempt after the order is safely saved. Email failure does not cancel an order.
- Google Identity Services sign-in integration scaffold for login and registration.

Google sign-in setup:
1. Open Google Cloud Console: https://console.cloud.google.com/ and create/select a project.
2. Configure the OAuth consent screen / Google Auth Platform and add your website domain as an authorized domain.
3. Create an OAuth Client ID of type Web application.
4. Add your live site origin (for example https://yourdomain.example) to Authorized JavaScript origins.
5. Copy the Client ID into config/google.php, replacing YOUR_GOOGLE_WEB_CLIENT_ID.apps.googleusercontent.com.
6. For local testing, add http://localhost as an authorized JavaScript origin too.
7. Test new Google registration and existing-account login. Google identity is matched by verified email. New Google accounts receive customer role only.

Email setup:
- The checkout calls PHP mail() after the database transaction commits. It uses orders@YOUR_CURRENT_HOST as the sender address.
- PHP mail delivery depends on the hosting provider's mail policy and sender-domain rules. Test on the actual host and check spam.
- If the host blocks PHP mail() or delivery fails, configure SMTP through a supported mail provider and replace send_order_confirmation() with authenticated SMTP. Do not put mail passwords in public files or commit them.

Deployment:
- Upload the updated project files to the web root (htdocs) and keep your existing database; database.sql has not been changed.
- Replace config/google.php Client ID before expecting Google sign-in to work.
- Test checkout with a low-priced test product and verify that order, stock, receipt, and email all behave correctly.
