<?php

namespace App\Exceptions;

use Exception;

// Thrown by RegisterForEvent when a registration is not allowed.
// Its message is written for the user: "Sorry, this event is full."
class RegistrationException extends Exception
{
    //
}
