<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration - CHANGE THESE AS NEEDED
$host = 'localhost';
     $dbname = 'mydb';
     $username = 'root';
     $password = '';

// Connect to database
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit();
}

// Get action from request
$action = '';
if (isset($_GET['action'])) {
    $action = $_GET['action'];
} elseif (isset($_POST['action'])) {
    $action = $_POST['action'];
}

// Route to appropriate function
try {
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
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid action specified'
            ]);
    }
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

// Dashboard statistics
function getDashboard($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM students");
        $studentCount = $stmt->fetch()['count'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM courses");
        $courseCount = $stmt->fetch()['count'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM enrollments");
        $enrollmentCount = $stmt->fetch()['count'];
        
        echo json_encode([
            'students' => intval($studentCount),
            'courses' => intval($courseCount),
            'enrollments' => intval($enrollmentCount)
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error fetching dashboard data: ' . $e->getMessage()
        ]);
    }
}

// Get all students
function getStudents($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM students ORDER BY id DESC");
        $students = $stmt->fetchAll();
        echo json_encode($students);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error fetching students: ' . $e->getMessage()
        ]);
    }
}

// Add new student
function addStudent($pdo) {
    try {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $dob = trim($_POST['date_of_birth'] ?? '');
        
        // Validate inputs
        if (empty($firstName) || empty($lastName) || empty($email) || empty($dob)) {
            echo json_encode([
                'success' => false, 
                'message' => 'All fields are required'
            ]);
            return;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid email format'
            ]);
            return;
        }
        
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Email already exists'
            ]);
            return;
        }
        
        // Insert student
        $stmt = $pdo->prepare("INSERT INTO students (first_name, last_name, email, date_of_birth) VALUES (?, ?, ?, ?)");
        $stmt->execute([$firstName, $lastName, $email, $dob]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Student added successfully',
            'id' => $pdo->lastInsertId()
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error adding student: ' . $e->getMessage()
        ]);
    }
}

// Update existing student
function updateStudent($pdo) {
    try {
        $id = intval($_POST['id'] ?? 0);
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $dob = trim($_POST['date_of_birth'] ?? '');
        
        // Validate inputs
        if ($id <= 0 || empty($firstName) || empty($lastName) || empty($email) || empty($dob)) {
            echo json_encode([
                'success' => false, 
                'message' => 'All fields are required'
            ]);
            return;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid email format'
            ]);
            return;
        }
        
        // Check if email already exists for other students
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Email already exists'
            ]);
            return;
        }
        
        // Update student
        $stmt = $pdo->prepare("UPDATE students SET first_name = ?, last_name = ?, email = ?, date_of_birth = ? WHERE id = ?");
        $stmt->execute([$firstName, $lastName, $email, $dob, $id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Student updated successfully'
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error updating student: ' . $e->getMessage()
        ]);
    }
}

// Delete student
function deleteStudent($pdo) {
    try {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid student ID'
            ]);
            return;
        }
        
        // Check if student exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()['count'] == 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Student not found'
            ]);
            return;
        }
        
        // Delete related enrollments first
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE student_id = ?");
        $stmt->execute([$id]);
        
        // Delete student
        $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Student deleted successfully'
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error deleting student: ' . $e->getMessage()
        ]);
    }
}

// Get all courses
function getCourses($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM courses ORDER BY id DESC");
        $courses = $stmt->fetchAll();
        echo json_encode($courses);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error fetching courses: ' . $e->getMessage()
        ]);
    }
}

// Add new course
function addCourse($pdo) {
    try {
        $courseName = trim($_POST['course_name'] ?? '');
        $courseCode = trim($_POST['course_code'] ?? '');
        $credits = intval($_POST['credits'] ?? 0);
        
        // Validate inputs
        if (empty($courseName) || empty($courseCode) || $credits <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'All fields are required and credits must be positive'
            ]);
            return;
        }
        
        // Check if course code already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE course_code = ?");
        $stmt->execute([$courseCode]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Course code already exists'
            ]);
            return;
        }
        
        // Insert course
        $stmt = $pdo->prepare("INSERT INTO courses (course_name, course_code, credits) VALUES (?, ?, ?)");
        $stmt->execute([$courseName, $courseCode, $credits]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Course added successfully',
            'id' => $pdo->lastInsertId()
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error adding course: ' . $e->getMessage()
        ]);
    }
}

// Update existing course
function updateCourse($pdo) {
    try {
        $id = intval($_POST['id'] ?? 0);
        $courseName = trim($_POST['course_name'] ?? '');
        $courseCode = trim($_POST['course_code'] ?? '');
        $credits = intval($_POST['credits'] ?? 0);
        
        // Validate inputs
        if ($id <= 0 || empty($courseName) || empty($courseCode) || $credits <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'All fields are required and credits must be positive'
            ]);
            return;
        }
        
        // Check if course code already exists for other courses
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE course_code = ? AND id != ?");
        $stmt->execute([$courseCode, $id]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Course code already exists'
            ]);
            return;
        }
        
        // Update course
        $stmt = $pdo->prepare("UPDATE courses SET course_name = ?, course_code = ?, credits = ? WHERE id = ?");
        $stmt->execute([$courseName, $courseCode, $credits, $id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Course updated successfully'
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error updating course: ' . $e->getMessage()
        ]);
    }
}

// Delete course
function deleteCourse($pdo) {
    try {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid course ID'
            ]);
            return;
        }
        
        // Check if course exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()['count'] == 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Course not found'
            ]);
            return;
        }
        
        // Delete related enrollments first
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE course_id = ?");
        $stmt->execute([$id]);
        
        // Delete course
        $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Course deleted successfully'
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error deleting course: ' . $e->getMessage()
        ]);
    }
}

// Get all enrollments
function getEnrollments($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM enrollments ORDER BY id DESC");
        $enrollments = $stmt->fetchAll();
        echo json_encode($enrollments);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error fetching enrollments: ' . $e->getMessage()
        ]);
    }
}

// Add new enrollment
function addEnrollment($pdo) {
    try {
        $studentId = intval($_POST['student_id'] ?? 0);
        $courseId = intval($_POST['course_id'] ?? 0);
        $enrollmentDate = trim($_POST['enrollment_date'] ?? '');
        
        // Validate inputs
        if ($studentId <= 0 || $courseId <= 0 || empty($enrollmentDate)) {
            echo json_encode([
                'success' => false, 
                'message' => 'All fields are required'
            ]);
            return;
        }
        
        // Check if student exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE id = ?");
        $stmt->execute([$studentId]);
        if ($stmt->fetch()['count'] == 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Student not found'
            ]);
            return;
        }
        
        // Check if course exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE id = ?");
        $stmt->execute([$courseId]);
        if ($stmt->fetch()['count'] == 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Course not found'
            ]);
            return;
        }
        
        // Check if enrollment already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ? AND course_id = ?");
        $stmt->execute([$studentId, $courseId]);
        if ($stmt->fetch()['count'] > 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Student is already enrolled in this course'
            ]);
            return;
        }
        
        // Insert enrollment
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, enrollment_date) VALUES (?, ?, ?)");
        $stmt->execute([$studentId, $courseId, $enrollmentDate]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Enrollment added successfully',
            'id' => $pdo->lastInsertId()
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error adding enrollment: ' . $e->getMessage()
        ]);
    }
}

// Delete enrollment
function deleteEnrollment($pdo) {
    try {
        $id = intval($_POST['id'] ?? 0);
        
        if ($id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Invalid enrollment ID'
            ]);
            return;
        }
        
        // Check if enrollment exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM enrollments WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetch()['count'] == 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Enrollment not found'
            ]);
            return;
        }
        
        // Delete enrollment
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Enrollment deleted successfully'
        ]);
    } catch(PDOException $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error deleting enrollment: ' . $e->getMessage()
        ]);
    }
}
?>