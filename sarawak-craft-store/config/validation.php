<?php

// Count characters safely, including Unicode characters
function get_text_length($text) {
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }

    preg_match_all('/./us', $text, $matches);
    return count($matches[0]);
}

// Normalize email
function normalize_email($email) {
    return strtolower(trim($email));
}

// Validate full name
function validate_full_name($name) {
    $name = trim($name);
    $length = get_text_length($name);

    if ($length < 3 || $length > 100) {
        return "Full name must be between 3 and 100 characters.";
    }

    if (!preg_match("/^[\p{L}\s.'@-]+$/u", $name)) {
        return "Full name contains invalid characters.";
    }

    return true;
}

// Validate email
function validate_email_address($email) {
    $email = normalize_email($email);

    if (strlen($email) > 100 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Please enter a valid email address.";
    }

    return true;
}

// Validate Malaysian mobile number
function validate_mobile_number($phone) {
    $phone = preg_replace('/[\s-]/', '', trim($phone));

    if (str_starts_with($phone, '+60')) {
        $phone = '0' . substr($phone, 3);
    } elseif (str_starts_with($phone, '60')) {
        $phone = '0' . substr($phone, 2);
    }

    if (!preg_match('/^01[0-9]{8,9}$/', $phone)) {
        return "Please enter a valid Malaysian mobile number.";
    }

    return true;
}

// Validate delivery address
function validate_delivery_address($address) {
    $address = trim($address);
    $length = get_text_length($address);

    if ($length < 10 || $length > 200) {
        return "Address must be between 10 and 200 characters.";
    }

    if (!preg_match('/\b[0-9]{5}\b/', $address)) {
        return "Address must include a 5-digit postcode.";
    }

    return true;
}

// Validate password strength
function validate_password_strength($password) {
    if (strlen($password) < 10 || strlen($password) > 64) {
        return "Password must be between 10 and 64 characters.";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        return "Password must contain at least one uppercase letter.";
    }

    if (!preg_match('/[a-z]/', $password)) {
        return "Password must contain at least one lowercase letter.";
    }

    if (!preg_match('/[0-9]/', $password)) {
        return "Password must contain at least one number.";
    }

    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return "Password must contain at least one special character.";
    }

    return true;
}

// Validate password confirmation
function validate_password_confirmation($password, $confirm_password) {
    if ($password !== $confirm_password) {
        return "Passwords do not match.";
    }

    return true;
}

// Validate product name
function validate_product_name($name) {
    $name = trim($name);
    $length = get_text_length($name);

    if ($length < 3 || $length > 100) {
        return "Product name must be between 3 and 100 characters.";
    }

    return true;
}

// Validate product description
function validate_product_description($description) {
    $description = trim($description);
    $length = get_text_length($description);

    if ($length < 20 || $length > 1000) {
        return "Product description must be between 20 and 1000 characters.";
    }

    return true;
}

// Validate product price
function validate_product_price($price) {
    $price = trim((string)$price);

    if (!preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', $price)) {
        return "Please enter a valid price with up to 2 decimal places.";
    }

    if ((float)$price <= 0 || (float)$price > 99999.99) {
        return "Product price must be greater than 0 and not exceed 99999.99.";
    }

    return true;
}

// Validate product stock
function validate_product_stock($stock) {
    if (filter_var($stock, FILTER_VALIDATE_INT) === false ||
        $stock < 0 || $stock > 9999) {
        return "Product stock must be an integer between 0 and 9999.";
    }

    return true;
}

?>