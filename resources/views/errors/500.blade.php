@include('errors.login-error', [
    'statusCode' => 500,
    'title' => 'Something Went Wrong',
    'message' => 'A server error occurred or your session became invalid. Please log in again.',
])
