@include('errors.layout', ['code' => \App\Support\ErrorPage::statusCode($exception ?? null, 400)])
