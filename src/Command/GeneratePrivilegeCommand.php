<?php

namespace App\Command;

use ReflectionClass;
use App\Entity\UsModule;
use App\Entity\UsOperation;
use App\Entity\UsSousModule;
use Symfony\Component\Finder\Finder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:generate-privilege',
    hidden: false,
    aliases: ['app:generate-privilege']
)]
class GeneratePrivilegeCommand extends Command
{
    private $em;
    public function __construct(ManagerRegistry $doctrine)
    {
        $this->em = $doctrine->getManager();
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('This command generates us_modules, us_sous_modules and us_operation for each new controller made.')
            ->setHelp('This command generates us_modules, us_sous_modules and us_operation for each new controller made.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $progressBar = new ProgressBar($output);
        $progressBar->setFormat('very_verbose_nomax');

        // Start the progress bar before entering the loop
        $progressBar->start();

        try {
            $this->em->getRepository(UsModule::class)->deactivateAllModules();
            $controllerDir = __DIR__ . '/../Controller';

            $finder = new Finder();
            $finder->in($controllerDir)->name('*.php');

            // Add controllers to ignore
            $excludedControllers = ['ApiController', 'IndexController', 'RegistrationController', 'SecurityController'];

            foreach ($finder as $file) {
                $controllerName = str_replace('Controller', '', $file->getBasename('.php'));

                $controllerDir = realpath(__DIR__ . '/../Controller');
                $relativePath = str_replace($controllerDir . DIRECTORY_SEPARATOR, '', str_replace('\\', DIRECTORY_SEPARATOR, $file->getRealPath()));
                $pathParts = explode(DIRECTORY_SEPARATOR, $relativePath);

                $controllerName = ucfirst(str_replace('Controller', '', pathinfo(array_pop($pathParts), PATHINFO_FILENAME)));

                // Skip excluded controllers
                $isStandalone = count($pathParts) === 0;
                if ($isStandalone && in_array($file->getBasename('.php'), $excludedControllers)) {
                    $progressBar->advance(); // Advance the bar here safely
                    continue;
                }

                $parentModule = null;
                foreach ($pathParts as $part) {
                    $moduleName = ucfirst($part);

                    $module = $this->em->getRepository(UsModule::class)->findOneBy([
                        'designation' => $moduleName,
                        'parent' => $parentModule,
                    ]);

                    if (!$module) {
                        $module = new UsModule();
                        $module->setDesignation($moduleName);
                        $module->setActive(true);
                        $module->setParent($parentModule);
                        $module->setPrefix(strtolower($moduleName));

                        $moduleCount = count($this->em->getRepository(UsModule::class)->findBy([
                            'parent' => $parentModule,
                        ]));

                        $module->setOrdre($moduleCount + 1);

                        $this->em->persist($module);
                    } else {
                        $module->setActive(true);
                    }

                    $this->em->flush();

                    $parentModule = $module;
                }

                $routeName = "";
                $namespace = 'App\\Controller\\' . str_replace(DIRECTORY_SEPARATOR, '\\', implode('\\', $pathParts) . '\\' . $file->getBasename('.php'));

                $namespace = str_replace('.php', '', $namespace);

                if (!class_exists($namespace)) {
                    $progressBar->advance(); // Ensure progress bar advances here as well
                    continue;
                }

                $reflection = new ReflectionClass($namespace);
                foreach ($reflection->getMethods() as $method) {
                    if (count($method->getAttributes()) > 0 and $method->getAttributes()[0]->getArguments() and $method->getAttributes()[0]->getArguments()[0] === "/") {
                        $routeName = $method->getAttributes()[0]->getArguments()["name"];
                    }
                }

                $module = $this->em->getRepository(UsModule::class)->findOneBy([
                    'designation' => $controllerName,
                    'parent' => $parentModule,
                ]) ?? new UsModule();

                $module->setDesignation($controllerName);
                $module->setActive(true);
                $module->setParent($parentModule);
                $module->setPrefix(strtolower($controllerName));

                $moduleCount = count($this->em->getRepository(UsModule::class)->findBy([
                    'parent' => $parentModule,
                ]));

                $module->setOrdre($moduleCount + 1);

                if (empty($pathParts)) {
                    $module->setLink(null);
                } else {
                    $module->setLink($routeName);

                    $operation = $this->em->getRepository(UsOperation::class)->findOneBy([
                        'designation' => 'consulter',
                        'module' => $module,
                    ]);

                    if (!$operation) {
                        $operation = new UsOperation();
                        $operation->setDesignation('consulter');
                        $operation->setModule($module);
                        $operation->setLink("#");
                        $operation->setClassTag("consulter");
                        $operation->setIdTag("consulter");
                        $operation->setOrdre("1");

                        $this->em->persist($operation);

                        $module->addOperation($operation);
                    }
                }

                $this->em->persist($module);
                $progressBar->advance(); // Advance progress bar after processing
            }

            $this->em->flush();

            $progressBar->finish();

            $io->success('Test data has been generated successfully!');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $progressBar->finish(); // Ensure progress bar finishes even on error
            $io->error('An error occurred while generating test data: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
