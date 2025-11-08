<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/../bootstrap.php';

use App\Auth;
use App\Database;
use App\Flash;
use App\Utils;

$pdo = Database::getConnection();
$action = $_GET['action'] ?? 'dashboard';

if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Flash::add('error', 'Please enter both username and password.');
            header('Location: index.php?action=login');
            exit;
        }

        if (Auth::attempt($username, $password)) {
            Flash::add('success', 'Welcome back!');
            header('Location: index.php');
            exit;
        }

        Flash::add('error', 'Invalid credentials. Try again.');
        header('Location: index.php?action=login');
        exit;
    }

    $pageTitle = 'Login';
    $flashMessages = Flash::consume();
    include __DIR__ . '/../templates/header.php';
    ?>
    <div class="card" style="max-width: 400px; margin: 2rem auto;">
        <h2>Admin Login</h2>
        <form method="post" action="index.php?action=login">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="Enter username" required>

            <label for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="Enter password" required>

            <button type="submit">Login</button>
        </form>
        <p style="margin-top: 1rem; font-size: 0.9rem;">Default credentials: <strong>admin / admin123</strong></p>
    </div>
    <?php
    include __DIR__ . '/../templates/footer.php';
    exit;
}

if (!Auth::check()) {
    header('Location: index.php?action=login');
    exit;
}

if ($action === 'logout') {
    Auth::logout();
    Flash::add('success', 'You have been logged out.');
    header('Location: index.php?action=login');
    exit;
}

if ($action === 'qr') {
    $sessionId = (int)($_GET['session_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT qr_token FROM sessions WHERE id = :id');
    $stmt->execute([':id' => $sessionId]);
    $session = $stmt->fetch();

    if (!$session) {
        http_response_code(404);
        exit('Session not found');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $checkInUrl = sprintf(
        '%s://%s%s/checkin.php?code=%s',
        $scheme,
        $host,
        $basePath === '' ? '' : $basePath,
        urlencode($session['qr_token'])
    );

    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    \QRcode::png($checkInUrl, false, QR_ECLEVEL_L, 6, 2);
    exit;
}

if ($action === 'delete_student' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['id'] ?? 0);

    if ($studentId > 0) {
        $stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
        $stmt->execute([':id' => $studentId]);
        Flash::add('success', 'Student removed successfully.');
    }

    header('Location: index.php?action=students');
    exit;
}

if ($action === 'delete_session' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $sessionId = (int)($_POST['id'] ?? 0);

    if ($sessionId > 0) {
        $stmt = $pdo->prepare('DELETE FROM sessions WHERE id = :id');
        $stmt->execute([':id' => $sessionId]);
        Flash::add('success', 'Session deleted successfully.');
    }

    header('Location: index.php?action=sessions');
    exit;
}

switch ($action) {
    case 'dashboard':
        $totalStudents = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
        $totalSessions = (int)$pdo->query('SELECT COUNT(*) FROM sessions')->fetchColumn();
        $totalCheckIns = (int)$pdo->query('SELECT COUNT(*) FROM attendance')->fetchColumn();

        $upcomingSessionsStmt = $pdo->query(
            'SELECT id, title, session_date, location
             FROM sessions
             WHERE datetime(session_date) >= datetime("now", "-1 day")
             ORDER BY datetime(session_date) ASC
             LIMIT 5'
        );
        $upcomingSessions = $upcomingSessionsStmt->fetchAll();

        $recentAttendanceStmt = $pdo->query(
            'SELECT a.check_in_time, s.title, st.full_name, st.student_id
             FROM attendance a
             JOIN sessions s ON s.id = a.session_id
             JOIN students st ON st.id = a.student_id
             ORDER BY datetime(a.check_in_time) DESC
             LIMIT 5'
        );
        $recentAttendance = $recentAttendanceStmt->fetchAll();

        $pageTitle = 'Dashboard';
        $flashMessages = Flash::consume();
        include __DIR__ . '/../templates/header.php';
        ?>
        <div class="grid">
            <div class="card">
                <h2>Overview</h2>
                <div class="stats">
                    <div><strong><?= $totalStudents ?></strong><br>Students</div>
                    <div><strong><?= $totalSessions ?></strong><br>Sessions</div>
                    <div><strong><?= $totalCheckIns ?></strong><br>Check-ins</div>
                </div>
            </div>
            <div class="card">
                <h2>Upcoming Sessions</h2>
                <?php if (empty($upcomingSessions)): ?>
                    <p>No upcoming sessions scheduled.</p>
                <?php else: ?>
                    <ul class="list">
                        <?php foreach ($upcomingSessions as $session): ?>
                            <li>
                                <a href="index.php?action=session&id=<?= (int)$session['id'] ?>">
                                    <?= Utils::h($session['title']) ?>
                                </a>
                                <br>
                                <small><?= Utils::formatDate($session['session_date']) ?><?= $session['location'] ? ' · ' . Utils::h($session['location']) : '' ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="card">
                <h2>Recent Check-ins</h2>
                <?php if (empty($recentAttendance)): ?>
                    <p>No check-ins yet.</p>
                <?php else: ?>
                    <ul class="list">
                        <?php foreach ($recentAttendance as $row): ?>
                            <li>
                                <?= Utils::h($row['full_name']) ?> (<?= Utils::h($row['student_id']) ?>)
                                <br>
                                <small><?= Utils::formatDate($row['check_in_time']) ?> · <?= Utils::h($row['title']) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
        <?php
        include __DIR__ . '/../templates/footer.php';
        break;

    case 'students':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $studentCode = trim($_POST['student_id'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($studentCode === '' || $fullName === '') {
                Flash::add('error', 'Student ID and full name are required.');
                header('Location: index.php?action=students');
                exit;
            }

            $stmt = $pdo->prepare('INSERT INTO students (student_id, full_name, email) VALUES (:student_id, :full_name, :email)');

            try {
                $stmt->execute([
                    ':student_id' => $studentCode,
                    ':full_name' => $fullName,
                    ':email' => $email !== '' ? $email : null,
                ]);
                Flash::add('success', 'Student added successfully.');
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    Flash::add('error', 'A student with that ID already exists.');
                } else {
                    Flash::add('error', 'Could not add student. Please try again.');
                }
            }

            header('Location: index.php?action=students');
            exit;
        }

        $studentsStmt = $pdo->query(
            'SELECT s.*, (
                SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.id
            ) AS attendance_count
            FROM students s
            ORDER BY s.created_at DESC'
        );
        $students = $studentsStmt->fetchAll();

        $pageTitle = 'Students';
        $flashMessages = Flash::consume();
        include __DIR__ . '/../templates/header.php';
        ?>
        <div class="card">
            <h2>Add Student</h2>
            <form method="post" action="index.php?action=students">
                <label for="student_id">Student ID</label>
                <input type="text" name="student_id" id="student_id" required>

                <label for="full_name">Full Name</label>
                <input type="text" name="full_name" id="full_name" required>

                <label for="email">Email (optional)</label>
                <input type="email" name="email" id="email">

                <button type="submit">Add Student</button>
            </form>
        </div>
        <div class="card">
            <h2>Student List</h2>
            <?php if (empty($students)): ?>
                <p>No students found.</p>
            <?php else: ?>
                <table>
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Check-ins</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= Utils::h($student['student_id']) ?></td>
                            <td><?= Utils::h($student['full_name']) ?></td>
                            <td><?= Utils::h($student['email']) ?></td>
                            <td><?= (int)$student['attendance_count'] ?></td>
                            <td class="actions">
                                <form method="post" action="index.php?action=delete_student" onsubmit="return confirm('Delete this student?');">
                                    <input type="hidden" name="id" value="<?= (int)$student['id'] ?>">
                                    <button type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
        include __DIR__ . '/../templates/footer.php';
        break;

    case 'sessions':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = trim($_POST['title'] ?? '');
            $sessionDate = trim($_POST['session_date'] ?? '');
            $location = trim($_POST['location'] ?? '');

            if ($title === '' || $sessionDate === '') {
                Flash::add('error', 'Title and date/time are required.');
                header('Location: index.php?action=sessions');
                exit;
            }

            $dateTime = DateTime::createFromFormat('Y-m-d\TH:i', $sessionDate);

            if (!$dateTime) {
                Flash::add('error', 'Invalid date format.');
                header('Location: index.php?action=sessions');
                exit;
            }

            $token = Utils::randomToken(32);

            $stmt = $pdo->prepare('INSERT INTO sessions (title, session_date, location, qr_token) VALUES (:title, :session_date, :location, :token)');
            try {
                $stmt->execute([
                    ':title' => $title,
                    ':session_date' => $dateTime->format('Y-m-d H:i:s'),
                    ':location' => $location !== '' ? $location : null,
                    ':token' => $token,
                ]);
                Flash::add('success', 'Session created successfully.');
            } catch (PDOException $exception) {
                Flash::add('error', 'Could not create session. Please try again.');
            }

            header('Location: index.php?action=sessions');
            exit;
        }

        $sessionsStmt = $pdo->query(
            'SELECT s.*, (
                SELECT COUNT(*) FROM attendance a WHERE a.session_id = s.id
            ) AS attendance_count
            FROM sessions s
            ORDER BY datetime(s.session_date) DESC'
        );
        $sessions = $sessionsStmt->fetchAll();

        $pageTitle = 'Sessions';
        $flashMessages = Flash::consume();
        include __DIR__ . '/../templates/header.php';
        ?>
        <div class="card">
            <h2>Create Session</h2>
            <form method="post" action="index.php?action=sessions">
                <label for="title">Title</label>
                <input type="text" name="title" id="title" required>

                <label for="session_date">Date &amp; Time</label>
                <input type="datetime-local" name="session_date" id="session_date" required>

                <label for="location">Location (optional)</label>
                <input type="text" name="location" id="location">

                <button type="submit">Create Session</button>
            </form>
        </div>
        <div class="card">
            <h2>Sessions</h2>
            <?php if (empty($sessions)): ?>
                <p>No sessions created yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                    <tr>
                        <th>Title</th>
                        <th>Date &amp; Time</th>
                        <th>Location</th>
                        <th>Check-ins</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sessions as $session): ?>
                        <tr>
                            <td><?= Utils::h($session['title']) ?></td>
                            <td><?= Utils::formatDate($session['session_date']) ?></td>
                            <td><?= Utils::h($session['location']) ?></td>
                            <td><?= (int)$session['attendance_count'] ?></td>
                            <td class="actions">
                                <a class="btn" href="index.php?action=session&id=<?= (int)$session['id'] ?>">View</a>
                                <form method="post" action="index.php?action=delete_session" style="display:inline;" onsubmit="return confirm('Delete this session? This will remove all related attendance records.');">
                                    <input type="hidden" name="id" value="<?= (int)$session['id'] ?>">
                                    <button type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
        include __DIR__ . '/../templates/footer.php';
        break;

    case 'session':
        $sessionId = (int)($_GET['id'] ?? 0);

        $stmt = $pdo->prepare('SELECT * FROM sessions WHERE id = :id');
        $stmt->execute([':id' => $sessionId]);
        $session = $stmt->fetch();

        if (!$session) {
            Flash::add('error', 'Session not found.');
            header('Location: index.php?action=sessions');
            exit;
        }

        $attendanceStmt = $pdo->prepare(
            'SELECT a.check_in_time, st.full_name, st.student_id
             FROM attendance a
             JOIN students st ON st.id = a.student_id
             WHERE a.session_id = :session_id
             ORDER BY datetime(a.check_in_time) ASC'
        );
        $attendanceStmt->execute([':session_id' => $sessionId]);
        $attendance = $attendanceStmt->fetchAll();

        $checkInLink = sprintf(
            '%s://%s%s/checkin.php?code=%s',
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http',
            $_SERVER['HTTP_HOST'] ?? 'localhost',
            rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'),
            urlencode($session['qr_token'])
        );

        $pageTitle = 'Session Details';
        $flashMessages = Flash::consume();
        include __DIR__ . '/../templates/header.php';
        ?>
        <div class="card">
            <h2><?= Utils::h($session['title']) ?></h2>
            <p><strong>Date:</strong> <?= Utils::formatDate($session['session_date']) ?></p>
            <?php if ($session['location']): ?>
                <p><strong>Location:</strong> <?= Utils::h($session['location']) ?></p>
            <?php endif; ?>
            <div class="qr-display">
                <h3>Scan for Check-in</h3>
                <img src="index.php?action=qr&session_id=<?= (int)$session['id'] ?>" alt="QR Code">
                <p><small>Direct link: <a href="<?= Utils::h($checkInLink) ?>" target="_blank"><?= Utils::h($checkInLink) ?></a></small></p>
            </div>
        </div>
        <div class="card">
            <h2>Attendance (<?= count($attendance) ?>)</h2>
            <?php if (empty($attendance)): ?>
                <p>No students have checked in yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                    <tr>
                        <th>Student</th>
                        <th>ID</th>
                        <th>Check-in Time</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($attendance as $entry): ?>
                        <tr>
                            <td><?= Utils::h($entry['full_name']) ?></td>
                            <td><?= Utils::h($entry['student_id']) ?></td>
                            <td><?= Utils::formatDate($entry['check_in_time']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
        include __DIR__ . '/../templates/footer.php';
        break;

    default:
        http_response_code(404);
        $pageTitle = 'Not Found';
        $flashMessages = Flash::consume();
        include __DIR__ . '/../templates/header.php';
        ?>
        <div class="card">
            <h2>Page not found</h2>
            <p>The page you requested does not exist.</p>
        </div>
        <?php
        include __DIR__ . '/../templates/footer.php';
        break;
}
