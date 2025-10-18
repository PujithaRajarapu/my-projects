<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration
$host = 'localhost';
$dbname = 'mydb';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Connection failed: ' . $e->getMessage()]);
    exit();
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch($action) {
    case 'dashboard':
        getDashboard($pdo);
        break;
    case 'getStudents':
        getStudents($pdo);
        break;
    case 'addStudent':
        addStudent($pdo);
        break;
    case 'updateStudent':
        updateStudent($pdo);
        break;
    case 'deleteStudent':
        deleteStudent($pdo);
        break;
    case 'getCourses':
        getCourses($pdo);
        break;
    case 'addCourse':
        addCourse($pdo);
        break;
    case 'updateCourse':
        updateCourse($pdo);
        break;
    case 'deleteCourse':
        deleteCourse($pdo);
        break;
    case 'getEnrollments':
        getEnrollments($pdo);
        break;
    case 'addEnrollment':
        addEnrollment($pdo);
        break;
    case 'deleteEnrollment':
        deleteEnrollment($pdo);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function getDashboard($pdo) {
    try {
        $studentCount = $pdo->query("SELECT COUNT(*) as count FROM students")->fetch()['count'];
        $courseCount = $pdo->query("SELECT COUNT(*) as count FROM courses")->fetch()['count'];
        $enrollmentCount = $pdo->query("SELECT COUNT(*) as count FROM enrollments")->fetch()['count'];
        
        echo json_encode([
            'students' => $studentCount,
            'courses' => $courseCount,
            'enrollments' => $enrollmentCount
        ]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getStudents($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM students ORDER BY id DESC");
        $students = $stmt->fetchAll();
        echo json_encode($students);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function addStudent($pdo) {
    try {
        $firstName = $_POST['first_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $dob = $_POST['date_of_birth'] ?? '';
        
        if (empty($firstName) || empty($lastName) || empty($email) || empty($dob)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            return;
        }
        
        $stmt = $pdo->prepare("INSERT INTO students (first_name, last_name, email, date_of_birth) VALUES (?, ?, ?, ?)");
        $stmt->execute([$firstName, $lastName, $email, $dob]);
        
        echo json_encode(['success' => true, 'message' => 'Student added successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateStudent($pdo) {
    try {
        $id = $_POST['id'] ?? '';
        $firstName = $_POST['first_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $dob = $_POST['date_of_birth'] ?? '';
        
        if (empty($id) || empty($firstName) || empty($lastName) || empty($email) || empty($dob)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        // Check if email already exists for other students
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            return;
        }
        
        $stmt = $pdo->prepare("UPDATE students SET first_name = ?, last_name = ?, email = ?, date_of_birth = ? WHERE id = ?");
        $stmt->execute([$firstName, $lastName, $email, $dob, $id]);
        
        echo json_encode(['success' => true, 'message' => 'Student updated successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteStudent($pdo) {
    try {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Student ID is required']);
            return;
        }
        
        // Delete related enrollments first
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE student_id = ?");
        $stmt->execute([$id]);
        
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getCourses($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM courses ORDER BY id DESC");
        $courses = $stmt->fetchAll();
        echo json_encode($courses);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function addCourse($pdo) {
    try {
        $courseName = $_POST['course_name'] ?? '';
        $courseCode = $_POST['course_code'] ?? '';
        $credits = $_POST['credits'] ?? '';
        
        if (empty($courseName) || empty($courseCode) || empty($credits)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        // Check if course code already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE course_code = ?");
        $stmt->execute([$courseCode]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Course code already exists']);
            return;
        }
        
        $stmt = $pdo->prepare("INSERT INTO courses (course_name, course_code, credits) VALUES (?, ?, ?)");
        $stmt->execute([$courseName, $courseCode, $credits]);
        
        echo json_encode(['success' => true, 'message' => 'Course added successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function updateCourse($pdo) {
    try {
        $id = $_POST['id'] ?? '';
        $courseName = $_POST['course_name'] ?? '';
        $courseCode = $_POST['course_code'] ?? '';
        $credits = $_POST['credits'] ?? '';
        
        if (empty($id) || empty($courseName) || empty($courseCode) || empty($credits)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        // Check if course code already exists for other courses
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE course_code = ? AND id != ?");
        $stmt->execute([$courseCode, $id]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Course code already exists']);
            return;
        }
        
        $stmt = $pdo->prepare("UPDATE courses SET course_name = ?, course_code = ?, credits = ? WHERE id = ?");
        $stmt->execute([$courseName, $courseCode, $credits, $id]);
        
        echo json_encode(['success' => true, 'message' => 'Course updated successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteCourse($pdo) {
    try {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Course ID is required']);
            return;
        }
        
        // Delete related enrollments first
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE course_id = ?");
        $stmt->execute([$id]);
        
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Course deleted successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getEnrollments($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM enrollments ORDER BY id DESC");
        $enrollments = $stmt->fetchAll();
        echo json_encode($enrollments);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function addEnrollment($pdo) {
    try {
        $studentId = $_POST['student_id'] ?? '';
        $courseId = $_POST['course_id'] ?? '';
        $enrollmentDate = $_POST['enrollment_date'] ?? '';
        
        if (empty($studentId) || empty($courseId) || empty($enrollmentDate)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        // Check if enrollment already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ? AND course_id = ?");
        $stmt->execute([$studentId, $courseId]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Student is already enrolled in this course']);
            return;
        }
        
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, enrollment_date) VALUES (?, ?, ?)");
        $stmt->execute([$studentId, $courseId, $enrollmentDate]);
        
        echo json_encode(['success' => true, 'message' => 'Enrollment added successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function deleteEnrollment($pdo) {
    try {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Enrollment ID is required']);
            return;
        }
        
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Enrollment deleted successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>