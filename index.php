<?php
/**
 * StayNest — Redesigned Public Landing Page
 * Displays real-time MySQL room availability & pricing. Zero fabricated reviews/statistics.
 */
require_once __DIR__ . '/includes/auth.php';

// Live DB metrics
$roomStats = $pdo->query(
    "SELECT
        COUNT(*) AS total_rooms,
        COALESCE(SUM(capacity), 0) AS total_beds,
        COALESCE(SUM(occupied_beds), 0) AS occupied_beds,
        SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END) AS maintenance_rooms
     FROM hostel_rooms"
)->fetch() ?: ['total_rooms' => 0, 'total_beds' => 0, 'occupied_beds' => 0, 'maintenance_rooms' => 0];

$availableBeds = max(0, (int)$roomStats['total_beds'] - (int)$roomStats['occupied_beds']);

// Live room types & pricing summary from DB
$roomTypeRows = $pdo->query(
    "SELECT room_type,
            COUNT(*) AS room_count,
            COALESCE(SUM(capacity), 0) AS total_beds,
            COALESCE(SUM(GREATEST(capacity - occupied_beds, 0)), 0) AS free_beds,
            MIN(hostel_fee) AS min_fee,
            MAX(hostel_fee) AS max_fee
     FROM hostel_rooms
     WHERE status != 'Maintenance'
     GROUP BY room_type
     ORDER BY min_fee DESC"
)->fetchAll();

// Live block-wise availability
$blockRows = $pdo->query(
    "SELECT block_name,
            COUNT(*) AS total_rooms,
            COALESCE(SUM(capacity), 0) AS total_beds,
            COALESCE(SUM(occupied_beds), 0) AS occupied_beds,
            SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) AS open_rooms
     FROM hostel_rooms
     GROUP BY block_name
     ORDER BY block_name ASC"
)->fetchAll();

$pageTitle = 'Smart Hostel & Student Management System';
require __DIR__ . '/components/head.php';
require __DIR__ . '/components/navbar_public.php';
?>

<!-- Split-Screen Hero Section -->
<section class="sn-hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <div class="sn-hero-badge">
          <i class="bi bi-shield-check"></i> Smart Campus Residence Portal
        </div>
        <h1 class="display-5 fw-bold mb-3" style="letter-spacing:-0.03em;line-height:1.12;">
          Modern hostel living, <span style="color:var(--sn-primary);">managed effortlessly.</span>
        </h1>
        <p class="lead mb-4" style="color:var(--sn-muted);font-size:1.06rem;">
          StayNest brings together room allocation, live bed availability, digital gate passes, transparent fee receipts, mess menus, and maintenance tracking in one unified student portal.
        </p>
        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-sn-primary btn-lg px-4">
            <i class="bi bi-file-earmark-plus me-2"></i>Apply for Hostel
          </a>
          <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-sn-outline btn-lg px-4">
            <i class="bi bi-box-arrow-in-right me-2"></i>Student Login
          </a>
        </div>
        <!-- Live DB counters (actual database values only) -->
        <div class="row g-3 pt-2">
          <div class="col-4">
            <div class="p-3 rounded-4 border" style="background:var(--sn-card);border-color:var(--sn-border)!important;">
              <div class="fw-bold fs-4" style="color:var(--sn-primary);"><?= (int)$roomStats['total_rooms'] ?></div>
              <div class="small text-muted">Hostel Rooms</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-4 border" style="background:var(--sn-card);border-color:var(--sn-border)!important;">
              <div class="fw-bold fs-4" style="color:var(--sn-secondary);"><?= $availableBeds ?></div>
              <div class="small text-muted">Available Beds</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-4 border" style="background:var(--sn-card);border-color:var(--sn-border)!important;">
              <div class="fw-bold fs-4" style="color:var(--sn-accent);"><?= (int)$roomStats['total_beds'] ?></div>
              <div class="small text-muted">Total Capacity</div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="sn-card p-3 p-md-4" style="border-radius:24px;">
          <img src="<?= e(asset('images/hero-hostel.svg')) ?>" alt="StayNest Campus Hostel Illustration" class="img-fluid rounded-4 w-100">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Facilities Section -->
<section id="facilities" class="py-5 border-top" style="border-color:var(--sn-border)!important;">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:640px;">
      <span class="sn-badge sn-badge-success mb-2">Campus Facilities</span>
      <h2 class="fw-bold mb-2" style="letter-spacing:-0.02em;">Everything students need to feel at home</h2>
      <p class="text-muted small mb-0">Designed for safety, focus, and hassle-free daily hostel operations.</p>
    </div>
    <div class="row g-4">
      <?php
      $facilities = [
        ['bi-wifi', 'High-Speed Wi-Fi', 'Reliable campus-wide wireless internet across study halls and residential wings.', 'sn-icon-emerald'],
        ['bi-shield-lock', '24/7 Security & Gate Pass', 'Digital leave approvals with verifiable gate pass codes and visitor entry logs.', 'sn-icon-info'],
        ['bi-cup-hot', 'Hygienic Mess Dining', 'Balanced weekly breakfast, lunch, snacks, and dinner menus with student ratings.', 'sn-icon-amber'],
        ['bi-tools', 'Fast Maintenance Support', 'Submit electrical, water, internet, or furniture issues with live tracking IDs.', 'sn-icon-emerald'],
        ['bi-credit-card', 'Transparent Fee Ledger', 'Clear breakdown of course and hostel dues with instant printable receipts.', 'sn-icon-info'],
        ['bi-clipboard2-check', 'Digital Attendance', 'Daily roll call tracking with monthly attendance percentage visibility.', 'sn-icon-amber'],
      ];
      foreach ($facilities as [$icon, $title, $desc, $tone]): ?>
        <div class="col-md-6 col-lg-4">
          <div class="sn-card sn-card-hover p-4 h-100">
            <div class="sn-stat-icon <?= $tone ?> mb-3"><i class="bi <?= $icon ?>"></i></div>
            <h5 class="fw-bold h6 mb-2"><?= e($title) ?></h5>
            <p class="small text-muted mb-0"><?= e($desc) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Live Room Availability Section -->
<section id="availability" class="py-5 border-top" style="background:var(--sn-card);border-color:var(--sn-border)!important;">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
        <span class="sn-badge sn-badge-success mb-2"><i class="bi bi-broadcast"></i> Live From Database</span>
        <h2 class="fw-bold mb-1" style="letter-spacing:-0.02em;">Real-Time Wing Availability</h2>
        <p class="text-muted small mb-0">Live occupancy counts pulled directly from our MySQL hostel inventory.</p>
      </div>
      <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-sn-primary btn-sm">Reserve Your Bed</a>
    </div>

    <div class="row g-4">
      <?php if (!$blockRows): ?>
        <div class="col-12">
          <div class="p-4 rounded-4 border text-center text-muted small">No hostel wings configured yet.</div>
        </div>
      <?php else: foreach ($blockRows as $b):
        $free = max(0, (int)$b['total_beds'] - (int)$b['occupied_beds']);
        $pct  = (int)$b['total_beds'] > 0 ? round(((int)$b['occupied_beds'] / (int)$b['total_beds']) * 100) : 0;
      ?>
        <div class="col-md-4">
          <div class="sn-card p-4 h-100" style="background:var(--sn-bg);">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <div>
                <h5 class="fw-bold h6 mb-1"><?= e($b['block_name']) ?></h5>
                <div class="small text-muted"><?= (int)$b['total_rooms'] ?> rooms &bull; <?= (int)$b['open_rooms'] ?> accepting</div>
              </div>
              <span class="sn-badge <?= $free > 0 ? 'sn-badge-success' : 'sn-badge-danger' ?>">
                <?= $free ?> Beds Free
              </span>
            </div>
            <div class="progress rounded-pill mb-2" style="height:8px;background:var(--sn-border);">
              <div class="progress-bar rounded-pill" style="width:<?= $pct ?>%;background:var(--sn-primary);"></div>
            </div>
            <div class="d-flex justify-content-between small text-muted">
              <span><?= (int)$b['occupied_beds'] ?> occupied</span>
              <span><?= $pct ?>% full</span>
            </div>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</section>

<!-- Room Types & Pricing -->
<section id="rooms" class="py-5 border-top" style="border-color:var(--sn-border)!important;">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:620px;">
      <span class="sn-badge sn-badge-warning mb-2">Room Types &amp; Fees</span>
      <h2 class="fw-bold mb-2" style="letter-spacing:-0.02em;">Flexible options for every student</h2>
      <p class="text-muted small mb-0">Actual fee ranges fetched from currently active rooms in StayNest.</p>
    </div>
    <div class="row g-4 justify-content-center">
      <?php
      $catalog = getRoomTypeCatalog();
      foreach ($roomTypeRows as $rt):
        $meta = $catalog[$rt['room_type']] ?? ['label' => $rt['room_type'] . ' Room', 'desc' => 'Well-ventilated student accommodation with essential amenities.'];
        $sameFee = abs((float)$rt['min_fee'] - (float)$rt['max_fee']) < 0.01;
      ?>
        <div class="col-md-6 col-lg-4">
          <div class="sn-card sn-card-hover p-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="sn-badge sn-badge-neutral"><?= e($rt['room_type']) ?></span>
              <span class="small fw-semibold" style="color:var(--sn-primary);"><?= (int)$rt['free_beds'] ?> beds open</span>
            </div>
            <h4 class="h5 fw-bold mb-2"><?= e($meta['label']) ?></h4>
            <p class="small text-muted mb-3"><?= e($meta['desc']) ?></p>
            <div class="mb-4">
              <span class="fs-3 fw-bold"><?= formatMoney((float)$rt['min_fee']) ?></span>
              <?php if (!$sameFee): ?>
                <span class="text-muted small"> – <?= formatMoney((float)$rt['max_fee']) ?></span>
              <?php endif; ?>
              <span class="text-muted small d-block">per academic term</span>
            </div>
            <div class="mt-auto">
              <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-sn-outline w-100">Apply for <?= e($rt['room_type']) ?></a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Application Process -->
<section id="process" class="py-5 border-top" style="background:var(--sn-card);border-color:var(--sn-border)!important;">
  <div class="container">
    <div class="text-center mx-auto mb-5" style="max-width:600px;">
      <span class="sn-badge sn-badge-info mb-2">Simple Process</span>
      <h2 class="fw-bold mb-2" style="letter-spacing:-0.02em;">From registration to room check-in in 4 steps</h2>
    </div>
    <div class="row g-4">
      <?php
      $steps = [
        ['01', 'Create Account', 'Register with your email and mobile number to activate your student portal.'],
        ['02', 'Submit Applications', 'Complete your admission details and preferred hostel room type online.'],
        ['03', 'Room & Bed Allocation', 'Wardens review and assign an available room and bed using live capacity checks.'],
        ['04', 'Pay Fees & Move In', 'Settle dues digitally, download your receipt, and check in with your gate pass.'],
      ];
      foreach ($steps as [$num, $stitle, $sdesc]): ?>
        <div class="col-md-6 col-lg-3">
          <div class="p-4 rounded-4 border h-100" style="background:var(--sn-bg);border-color:var(--sn-border)!important;">
            <div class="fw-bold fs-2 mb-2" style="color:var(--sn-secondary);opacity:0.85;"><?= $num ?></div>
            <h5 class="h6 fw-bold mb-2"><?= e($stitle) ?></h5>
            <p class="small text-muted mb-0"><?= e($sdesc) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FAQ Section -->
<section id="faq" class="py-5 border-top" style="border-color:var(--sn-border)!important;">
  <div class="container" style="max-width:820px;">
    <div class="text-center mb-4">
      <span class="sn-badge sn-badge-neutral mb-2">FAQ</span>
      <h2 class="fw-bold" style="letter-spacing:-0.02em;">Frequently Asked Questions</h2>
    </div>
    <div class="accordion" id="faqAccordion">
      <?php
      $faqs = [
        ['How do I apply for a hostel room?', 'Register a student account, complete the Admission Form, and submit a Hostel Application choosing your preferred room type and wing.'],
        ['Can I request a room change later?', 'Yes. Once allocated, visit the Room Change section in your dashboard, pick an available room from the map, and submit your reason for warden review.'],
        ['How do digital gate passes work?', 'After your leave request is approved by the warden, a printable digital gate pass with a unique verification code and expiry timestamp is generated automatically.'],
        ['Are online fee payments real transactions?', 'No. All payments inside this local StayNest installation are simulated for academic demonstration and generate verifiable demo receipts only.'],
      ];
      foreach ($faqs as $idx => [$q, $a]): ?>
        <div class="accordion-item border mb-2 rounded-4 overflow-hidden" style="border-color:var(--sn-border)!important;">
          <h3 class="accordion-header">
            <button class="accordion-button fw-semibold <?= $idx === 0 ? '' : 'collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq<?= $idx ?>">
              <?= e($q) ?>
            </button>
          </h3>
          <div id="faq<?= $idx ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
            <div class="accordion-body small text-muted"><?= e($a) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Contact Section -->
<section id="contact" class="py-5 border-top" style="background:var(--sn-card);border-color:var(--sn-border)!important;">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-lg-6">
        <span class="sn-badge sn-badge-success mb-2">Get in Touch</span>
        <h2 class="fw-bold mb-2">Need help with hostel admission?</h2>
        <p class="text-muted small mb-4">Our hostel administration office is available Monday through Saturday for inquiries regarding room allocation, fee schedules, and campus guidelines.</p>
        <div class="d-grid gap-3 small">
          <div class="d-flex align-items-center gap-3">
            <div class="sn-stat-icon sn-icon-emerald"><i class="bi bi-envelope"></i></div>
            <div><div class="text-muted">Email Support</div><strong>office@staynest.edu</strong></div>
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="sn-stat-icon sn-icon-info"><i class="bi bi-telephone"></i></div>
            <div><div class="text-muted">Warden Desk</div><strong>+91 80 4100 2200</strong></div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="p-4 p-md-5 rounded-4 border text-center" style="background:var(--sn-primary-soft);border-color:rgba(16,185,129,0.25)!important;">
          <h4 class="fw-bold mb-2">Ready to join StayNest?</h4>
          <p class="small text-muted mb-4">Create your account today to check real-time rooms, submit applications, and access student services.</p>
          <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-sn-primary">Create Student Account</a>
            <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-sn-outline bg-white text-dark">Sign In</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/components/footer_public.php'; ?>
