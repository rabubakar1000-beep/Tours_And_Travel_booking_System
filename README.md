# TripNaija

TripNaija is a core PHP domestic flight booking system for XAMPP/Apache with:

- PHP (no framework)
- MySQL
- TailwindCSS via CDN
- Session-based authentication
- Booking confirmations
- Simulated payments
- In-app notifications with unread counts and history
- Forgot password reset flow with secure tokens
- Printable and PDF receipt generation
- User and admin dashboards

## Features

- User registration and login
- Legacy-password-safe login upgrade to hashed passwords
- Search flights by departure location, destination location, travel date, and price range
- Expanded Nigerian flight location dropdowns including Lagos, Abuja, Kano, Katsina, Jigawa, Adamawa, Bauchi, Borno, Osun, Port Harcourt, and Niger
- Validation that prevents the same location being used for both departure and destination
- Booking form route selection with booking-specific departure and destination
- Booking reference generation
- Responsive booking confirmation page
- Simulated payment form with payment reference generation
- Mobile-friendly dashboard access to booking confirmations even when no email is added
- Admin management for flights, bookings, users, and payments
- Automatic database bootstrap on first run
- Seeded admin account

## Local URL

```text
http://localhost/tripnaija/tripnaija/
```

## Admin Login

- Email: `admin@tripnaija.com`
- Password: `admin123`

## Main User Flow

1. Register or log in
2. Search domestic flights
3. Open a flight details page
4. Choose route details and create a booking
5. Receive a booking confirmation and unique booking reference in the dashboard
6. Click `Pay Now`
7. Submit the simulated payment form
8. Receive `Payment Successful`
9. Return to the booking confirmation page with payment details

## Main Tables

- `users`
- `tours` (used for flight/package records)
- `bookings`
- `payments`
- `notifications`
- `password_reset_tokens`

## Notes

- The payment flow is simulated only. No real payment gateway or external payment API is used.
- Confirmation email sending is optional and uses PHP `mail()` when available on the server.
- The app auto-creates or updates the admin account during bootstrap.
