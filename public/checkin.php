<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/../bootstrap.php';

use App\Database;
use App\Flash;
use App\Utils;

$pdo = Database::getConnection();
$code = trim($_GET['code'] ?? ($_POST['code'] ?? ''));

if ($code === '') {
    http_response_code(400);
    echo 'Missing session code.';
    exit;
}

$sessionStmt = $pdo->prepare('SELECT id, title, session_date, location FROM sessions WHERE qr_token = :token LIMIT 1');
$sessionStmt->execute([':token' => $code]);
$session = $sessionStmt->fetch();

if (!$session) {
    http_response_code(404);
    echo 'Session not found or QR code has expired.';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentCode = trim($_POST['student_id'] ?? '');

    if ($studentCode === '') {
        Flash::add('error', 'Student ID is required.');
        header('Location: checkin.php?code=' . urlencode($code));
        exit;
    }

    $studentStmt = $pdo->prepare('SELECT id, full_name FROM students WHERE student_id = :student_id LIMIT 1');
    $studentStmt->execute([':student_id' => $studentCode]);
    $student = $studentStmt->fetch();

    if (!$student) {
        Flash::add('error', 'Student not found. Please contact your instructor.');
        header('Location: checkin.php?code=' . urlencode($code));
        exit;
    }

    $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM attendance WHERE session_id = :session_id AND student_id = :student_id');
    $checkStmt->execute([
        ':session_id' => $session['id'],
        ':student_id' => $student['id'],
    ]);

    $already = (int)$checkStmt->fetchColumn();

    if ($already > 0) {
        Flash::add('error', 'You have already checked in for this session.');
        header('Location: checkin.php?code=' . urlencode($code));
        exit;
    }

    $insert = $pdo->prepare('INSERT INTO attendance (session_id, student_id) VALUES (:session_id, :student_id)');
    $insert->execute([
        ':session_id' => $session['id'],
        ':student_id' => $student['id'],
    ]);

    Flash::add('success', 'Thanks ' . $student['full_name'] . '! Your attendance has been recorded.');
    header('Location: checkin.php?code=' . urlencode($code));
    exit;
}

$pageTitle = 'Student Check-in';
$flashMessages = Flash::consume();
include __DIR__ . '/../templates/header.php';
?>
<div class="card" style="max-width: 520px; margin: 2rem auto;">
    <h2><?= Utils::h($session['title']) ?></h2>
    <p>
        <strong>Date:</strong> <?= Utils::formatDate($session['session_date']) ?><br>
        <?php if (!empty($session['location'])): ?>
            <strong>Location:</strong> <?= Utils::h($session['location']) ?><br>
        <?php endif; ?>
    </p>
    <form method="post" action="checkin.php">
        <input type="hidden" name="code" value="<?= Utils::h($code) ?>">
        <label for="student_id">Student ID</label>
        <input type="text" name="student_id" id="student_id" placeholder="Enter your student ID" required autofocus>
        <button type="submit">Check In</button>
    </form>
    <p style="font-size: 0.9rem; color: #555;">Having trouble? Show this page to your instructor.</p>
</div>
<?php
include __DIR__ . '/../templates/footer.php';
