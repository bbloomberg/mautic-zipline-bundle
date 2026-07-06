<?php

declare(strict_types=1);

namespace MauticPlugin\MauticZiplineBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Contracts\Translation\TranslatorInterface;

class ConnectionValidator extends ConstraintValidator
{
    private \MauticPlugin\MauticZiplineBundle\Client\Connection $connection;

    private TranslatorInterface $translator;

    public function __construct(\MauticPlugin\MauticZiplineBundle\Client\Connection $connection, TranslatorInterface $translator)
    {
        $this->connection = $connection;
        $this->translator = $translator;
    }

    public function validate($value, Constraint $constraint)
    {
        if (!$this->connection->isValidToken()) {
            $this->context->buildViolation($this->translator->trans($constraint->message))
                ->setParameter('{{ value }}', $value)
                ->addViolation();
        }
    }
}
