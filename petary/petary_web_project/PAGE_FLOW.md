# Page / HTTP / PHP / SQL flow (starter for team validation)

### Create booking (Student)
Rooms page → Book this room → Fill form → JS fetch POST to `api.php?action=booking_create` → CSRF + role validation → InnoDB transaction → `SELECT room ... FOR UPDATE` → Check `booking` and `room_availability` overlaps → `INSERT booking` → `INSERT booking_log` → `INSERT notification` → JSON success → Browser navigates to My Bookings.

### Read bookings (Student/Admin)
My Bookings page → GET `index.php?page=bookings` → session authorization → PDO `SELECT ... JOIN room JOIN user` (student restricted to own user_id; admin can view all) → table generated in PHP → JavaScript status filter is client-side only.

### Update/reschedule booking (Student)
My Bookings → Edit pending booking → JS POST `booking_reschedule` → verify booking ownership and Pending status → room row lock → overlap check excluding self → `UPDATE booking` → append log + notification → JSON success → reload.

### Delete/cancel booking (Student)
My Bookings → Cancel → browser confirmation → JS POST `booking_cancel` → verify ownership and allowed status → row locks → `UPDATE booking SET booking_status='Cancelled'` (soft delete) → log + notification → JSON success → reload.

### Admin room management
Admin console → Add/Edit/Delete room → JS POST `room_save`/`room_delete` → admin role validation → SQL INSERT/UPDATE/DELETE with FK constraints; active bookings will prevent hard delete → JSON response → reload.

### Admin booking decision
Admin console → Approve/Reject → JS POST `booking_decide` → admin verification + room lock → verify Pending → recheck conflicts before approval → SQL UPDATE booking → append log/notification → JSON response → reload.

### Notification state update
Notifications → Mark read → JS POST `notification_read` → `UPDATE notification WHERE user_id=authenticated_user_id` → JSON success → reload.
