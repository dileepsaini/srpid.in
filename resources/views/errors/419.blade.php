@include('errors.login-error', [
    'statusCode' => 419,
    'title' => 'Session Expired',
    'message' => 'Your session has expired after being idle. Please log in again to continue.',
])
