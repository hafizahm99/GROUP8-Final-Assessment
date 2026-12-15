<?php
const MY_STATES = ['Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis',
  'Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','Kuala Lumpur','Labuan','Putrajaya'];

function get_text_length($text) {
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}
function normalize_email($email) { return strtolower(trim($email)); }

// Turns +60 12-345 6789, 60123456789 or 012-3456789 into 0123456789 (one stored format)
function normalize_mobile_number($phone) {
    $phone = preg_replace('/[\s-]/', '', trim($phone));
    if (str_starts_with($phone, '+60')) $phone = '0' . substr($phone, 3);
    elseif (str_starts_with($phone, '60')) $phone = '0' . substr($phone, 2);
    return $phone;
}

function validate_full_name($name) {
    $name = trim($name);
    $len = get_text_length($name);
    if ($len < 3 || $len > 100) return "Full name must be between 3 and 100 characters.";
    if (!preg_match("/^[\p{L} '\-.@\/]+$/u", $name)) return "Full name may only contain letters, spaces and ' - . @ /";
    return true;
}
function validate_email_address($email) {
    $email = normalize_email($email);
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return "Please enter a valid email address (max 100 characters).";
    return true;
}
function validate_mobile_number($phone) {
    if (!preg_match('/^01[0-9]{8,9}$/', normalize_mobile_number($phone))) return "Please enter a valid Malaysian mobile number, e.g. 0128765432.";
    return true;
}
function validate_delivery_address($address) {
    $len = get_text_length(trim($address));
    if ($len < 10 || $len > 200) return "Address must be between 10 and 200 characters.";
    return true;
}
function validate_postcode($postcode) {
    return preg_match('/^[0-9]{5}$/', trim($postcode)) ? true : "Postcode must be exactly 5 digits.";
}
function validate_city($city) {
    $len = get_text_length(trim($city));
    return ($len >= 2 && $len <= 60) ? true : "City is required (2-60 characters).";
}
function validate_state($state) {
    return in_array($state, MY_STATES, true) ? true : "Please choose a state from the list.";
}
function validate_password_strength($password) {
    if (strlen($password) < 10 || strlen($password) > 64) return "Password must be between 10 and 64 characters.";
    if (!preg_match('/[A-Z]/', $password)) return "Password must contain at least one uppercase letter.";
    if (!preg_match('/[a-z]/', $password)) return "Password must contain at least one lowercase letter.";
    if (!preg_match('/[0-9]/', $password)) return "Password must contain at least one number.";
    if (!preg_match('/[^A-Za-z0-9]/', $password)) return "Password must contain at least one special character.";
    return true;
}
function validate_password_confirmation($password, $confirm) {
    return $password === $confirm ? true : "Passwords do not match.";
}
function validate_product_name($name) {
    $len = get_text_length(trim($name));
    return ($len >= 3 && $len <= 100) ? true : "Product name must be between 3 and 100 characters.";
}
function validate_product_description($d) {
    $len = get_text_length(trim($d));
    return ($len >= 20 && $len <= 1000) ? true : "Product description must be between 20 and 1000 characters.";
}
function validate_product_price($price) {
    $price = trim((string)$price);
    if (!preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', $price)) return "Please enter a valid price with up to 2 decimal places.";
    if ((float)$price <= 0 || (float)$price > 99999.99) return "Product price must be above 0 and not exceed 99999.99.";
    return true;
}
function validate_product_stock($stock) {
    if (filter_var($stock, FILTER_VALIDATE_INT) === false || $stock < 0 || $stock > 9999) return "Product stock must be a whole number between 0 and 9999.";
    return true;
}
