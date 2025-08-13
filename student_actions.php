<?php
// FILE: student_actions.php (Handles assignment and feedback submissions)
session_start();

// Security Check: Only logged-in students can perform these actions.
if (!isset($_SESSION['username']) || $_SESSION['user_type'] !== 'student') {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';

// Determine which form was submitted
$action = $_POST['action'] ?? '';

switch ($action) {
    // This case runs when an assignment is submitted
    case 'submit_assignment':
        $assignment_id = $_POST['assignment_id'];
        $student_id = $_POST['student_id'];
        $submission_text = trim($_POST['submission_text']);
        $submission_file_path = null; // This will store the filename in the database

        // --- VALIDATION: Ensure at least text or a file is submitted ---
        if (empty($submission_text) && (!isset($_FILES['submission_file']) || $_FILES['submission_file']['error'] == UPLOAD_ERR_NO_FILE)) {
            $_SESSION['message'] = "You must either type an answer or upload a file.";
            $_SESSION['message_type'] = "error";
            header("Location: student_dashboard.php");
            exit();
        }

        // --- FILE UPLOAD HANDLING ---
        // Check if a file was uploaded without errors
        if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/'; // The folder we created to store files
            $file_info = $_FILES['submission_file'];
            
            $file_name = basename($file_info['name']);
            $file_tmp = $file_info['tmp_name'];
            $file_size = $file_info['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            // Define allowed file types
            $allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png'];

            // 1. Validate file type
            if (!in_array($file_ext, $allowed_extensions)) {
                $_SESSION['message'] = "Invalid file type. Only PDF, JPG, and PNG files are allowed.";
                $_SESSION['message_type'] = "error";
                header("Location: student_dashboard.php");
                exit();
            }

            // 2. Validate file size (e.g., 5MB limit)
            if ($file_size > 5 * 1024 * 1024) { 
                $_SESSION['message'] = "File is too large. Maximum size is 5MB.";
                $_SESSION['message_type'] = "error";
                header("Location: student_dashboard.php");
                exit();
            }

            // 3. Create a unique filename to prevent overwriting existing files
            // Format: sub_[unique_id].[original_extension]
            $submission_file_path = 'sub_' . uniqid('', true) . '.' . $file_ext;
            $destination = $upload_dir . $submission_file_path;

            // 4. Move the uploaded file from the temporary directory to our 'uploads' folder
            if (!move_uploaded_file($file_tmp, $destination)) {
                $_SESSION['message'] = "There was an error uploading your file. Please try again.";
                $_SESSION['message_type'] = "error";
                header("Location: student_dashboard.php");
                exit();
            }
        }

        // --- Insert submission record into the Database ---
        $stmt = $conn->prepare("INSERT INTO tbl_assignment_submission (assignment_id, student_id, submission_text, submission_file) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiss", $assignment_id, $student_id, $submission_text, $submission_file_path);

        if ($stmt->execute()) {
            $_SESSION['message'] = "Assignment submitted successfully!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Database error while submitting assignment: " . $stmt->error;
            $_SESSION['message_type'] = "error";
        }
        $stmt->close();
        break;

    // This case runs when feedback is submitted
    case 'submit_feedback':
        $student_id = $_POST['student_id'];
        $comment = trim($_POST['comment']);

        if (empty($comment)) {
            $_SESSION['message'] = "Feedback comment cannot be empty.";
            $_SESSION['message_type'] = "error";
            header("Location: student_dashboard.php");
            exit();
        }

        $stmt = $conn->prepare("INSERT INTO tbl_feedback (student_id, comment) VALUES (?, ?)");
        $stmt->bind_param("is", $student_id, $comment);

        if ($stmt->execute()) {
            $_SESSION['message'] = "Thank you for your feedback!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Error submitting feedback: " . $stmt->error;
            $_SESSION['message_type'] = "error";
        }
        $stmt->close();
        break;
}

$conn->close();
// Redirect back to the student dashboard after the action is complete
header("Location: student_dashboard.php");
exit();
?>
