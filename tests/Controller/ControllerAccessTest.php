<?php

namespace TomAtom\JobQueueBundle\Tests\Controller;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use TomAtom\JobQueueBundle\Controller\CommandController;
use TomAtom\JobQueueBundle\Controller\JobController;
use TomAtom\JobQueueBundle\Security\JobQueuePermissions;

class ControllerAccessTest extends TestCase
{
    public function testEveryRouteRequiresRole(): void
    {
        $checked = 0;
        foreach ([JobController::class, CommandController::class] as $controller) {
            $class = new ReflectionClass($controller);
            foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getAttributes(Route::class) === []) {
                    continue;
                }
                self::assertNotEmpty(
                    [...$class->getAttributes(IsGranted::class), ...$method->getAttributes(IsGranted::class)],
                    sprintf('%s::%s() is accessible without a role', $controller, $method->getName())
                );
                $checked++;
            }
        }
        self::assertGreaterThan(0, $checked);
    }

    /**
     * The live output exposes the same data as the job detail.
     */
    public function testLiveOutputRequiresSameRoleAsDetail(): void
    {
        foreach (['detail', 'ajaxUpdateOutput'] as $action) {
            $attributes = (new ReflectionMethod(JobController::class, $action))->getAttributes(IsGranted::class);
            self::assertCount(1, $attributes, $action);
            self::assertSame(JobQueuePermissions::ROLE_JOB_READ, $attributes[0]->newInstance()->attribute, $action);
        }
    }
}
