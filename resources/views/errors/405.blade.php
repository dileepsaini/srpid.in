@include('errors.login-error', [
    'statusCode' => 405,
    'title' => 'Session Expired or Invalid Request',
    'message' => 'Your session may have timed out or the page was reloaded improperly. Please log in again.',
])
