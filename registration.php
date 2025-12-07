<?php
// Define the path to the JSON storage file
$file_path = 'users.json';
// Initialize an empty array for errors
$errors = [];
// Initialize success message variable
$success_message = '';

// Function to safely read and decode JSON file content
function read_users($path) {
    if (!file_exists($path)) {
        // Create file with an empty array if it doesn't exist
        if (file_put_contents($path, json_encode([])) === false) {
            die("Fatal Error: Could not create or write to users.json file.");
        }
        return [];
    }
    
    $json_data = file_get_contents($path);
    if ($json_data === false) {
        die("Error: Could not read users.json file.");
    }

    $users = json_decode($json_data, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        die("Error: Invalid JSON format in users.json.");
    }
    
    return is_array($users) ? $users : [];
}

// Function to safely encode and write data to the JSON file
function write_users($path, $data) {
    $json_data = json_encode($data, JSON_PRETTY_PRINT);
    if ($json_data === false) {
        die("Error: Failed to encode user data to JSON format.");
    }

    if (file_put_contents($path, $json_data) === false) {
        // Step 9: Error handling for file write failure
        die("Error: Failed to write data to users.json file. Check permissions.");
    }
    return true;
}

// Check if the form was submitted (Step 4)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and retrieve form data
    $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Step 2: Implement Form Validation
    
    // 1. All fields filled
    if (empty($name)) {
        $errors['name'] = 'Name is required.';
    }
    if (empty($email)) {
        $errors['email'] = 'Email is required.';
    }
    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    }
    if (empty($confirm_password)) {
        $errors['confirm_password'] = 'Confirm password is required.';
    }

    // 2. Email format validation
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format.';
    }

    // 3. Password criteria validation (Min 8 chars, requires special character, digit, and letter)
    // Note: A simpler check (e.g., minimum 8 length) can be used for basic requirements.
    $min_length = 8;
    if (strlen($password) < $min_length) {
        $errors['password'] = "Password must be at least {$min_length} characters long.";
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password) || !preg_match('/[^A-Za-z\d]/', $password)) {
        // Regex check for complexity
        $errors['password'] = 'Password must include a letter, a number, and a special character.';
    }

    // 4. Password mismatch check
    if (!empty($password) && !empty($confirm_password) && $password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }
    
    // Check if email already exists
    if (!isset($errors['email'])) {
        $users = read_users($file_path);
        foreach ($users as $user) {
            if ($user['email'] === $email) {
                $errors['email'] = 'This email is already registered.';
                break;
            }
        }
    }

    // If validation succeeds (no errors)
    if (empty($errors)) {
        
        // Step 5: Hash the user's password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Create the new user associative array
        $new_user = [
            'name' => $name,
            'email' => $email,
            'password' => $hashed_password
        ];

        // Read existing users again (if already read for email check, this is redundant but ensures atomicity)
        // If the email check was done successfully, $users already holds the array.
        
        // Step 6: Add the new user to the existing array
        $users[] = $new_user;
        
        // Step 7: Write the updated array back to "users.json"
        if (write_users($file_path, $users)) {
            // Step 8: Provide user feedback after successful registration
            $success_message = '✅ Registration successful! Your information has been securely stored.';
            // Clear form fields after successful submission
            $name = $email = '';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Registration System</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .container { max-width: 500px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); }
        h2 { text-align: center; color: #333; }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;
        }
        .error { color: red; font-size: 0.9em; margin-top: 5px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .form-group { margin-bottom: 15px; }
        button { background-color: #007bff; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 20px; }
        button:hover { background-color: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h2>User Registration</h2>
        
        <?php if (!empty($success_message)): ?>
            <div class="success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
            
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
                <?php if (isset($errors['name'])): ?><div class="error"><?php echo $errors['name']; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email Address:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                <?php if (isset($errors['email'])): ?><div class="error"><?php echo $errors['email']; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
                <?php if (isset($errors['password'])): ?><div class="error"><?php echo $errors['password']; ?></div><?php endif; ?>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <?php if (isset($errors['confirm_password'])): ?><div class="error"><?php echo $errors['confirm_password']; ?></div><?php endif; ?>
            </div>

            <button type="submit">Register</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            **Password Requirements:** Min 8 chars, must include a letter, a digit, and a special character.
        </p>
    </div>
</body>
</html>