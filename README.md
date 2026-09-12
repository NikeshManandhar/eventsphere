# EventSphere

Venue-first Event Management & Organizing System.

Flow: Explore Venue → Select Venue → Login → Enter Event Details → Customize → Live Cost Estimate → Submit Booking → Admin Review → Final Amount → Payment.

No tickets. No packages.


Payment gateway: EventSphere uses eSewa ePay v2 for online payments. The included configuration is for eSewa UAT/testing (EPAYTEST); production requires merchant-issued credentials and the production gateway URL.


Final user workflow:
Explore Venue -> Venue Details -> Customize / Estimate -> Live Cost Estimation -> Review Estimated Cost -> Login/Register -> Create Event -> Book Selected Venue -> Booking Submitted -> Admin Review -> Final Amount -> Payment -> Booking Confirmation.
Food pricing in the public estimator is per guest and is multiplied by the guest count. Venue cost is set by admin.

Food prices in the public estimator are per guest and multiply by the number of guests.

## Official EventSphere workflow

Explore Venue → Venue Details → Customize / Estimate → Live Cost Estimation → Review Estimated Cost → Login/Register → Create Event → Book Selected Venue → Booking Submitted → Admin Review → Final Amount → Payment → Booking Confirmation

Rules:
- Visitors can explore venues and view venue details without logging in.
- Customization and initial live estimation happen before login.
- Food uses fixed prices: each selected food item is added once and is never multiplied by guest count.
- Guest count affects only services explicitly priced per guest/person.
- Login/Register occurs only after the estimate is reviewed.
- Create Event collects event name, event type, date/time, guest count and requirements.
- Booking is submitted only after the event details are completed.
- Admin reviews the booking and sets the final amount.
- Payment is available only after the admin requests payment.
- Booking confirmation follows successful payment.
