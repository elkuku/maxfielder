<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Waypoint;
use App\Repository\WaypointRepository;
use App\Service\WayPointHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:cleandb',
    description: 'Cleanup the database'
)]
class CleandbCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WaypointRepository $waypointRepository,
        private readonly WayPointHelper $wayPointHelper
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $errorCount = 0;
        $warningCount = 0;
        $io = new SymfonyStyle($input, $output);

        $waypoints = $this->waypointRepository->findAll();

        $progressBar = new ProgressBar($output, count($waypoints));

        foreach ($waypoints as $waypoint) {
            [$errs, $warns] = $this->processWaypoint($waypoint, $io);
            $errorCount += $errs;
            $warningCount += $warns;
            $progressBar->advance();
        }

        $this->entityManager->flush();

        $progressBar->finish();

        if (0 !== $errorCount) {
            $io->error(sprintf('There have been %d errors', $errorCount));
        }

        if (0 !== $warningCount) {
            $io->warning(sprintf('There have been %d warnings', $warningCount));
        }

        if (0 === $errorCount && 0 === $warningCount) {
            $io->success('Database is clean.');

            return Command::SUCCESS;
        }

        return Command::FAILURE;
    }

    /**
     * @return array{int, int}
     */
    private function processWaypoint(Waypoint $waypoint, SymfonyStyle $io): array
    {
        $errorCount = 0;
        $warningCount = 0;

        if (\in_array($waypoint->getLat(), [null, 0.0], true) || \in_array($waypoint->getLon(), [null, 0.0], true)) {
            $io->error(sprintf('"%s" missing location', $waypoint->getName()));
            ++$errorCount;
            $this->entityManager->remove($waypoint);
        }

        if (null === $waypoint->getName() || '' === $waypoint->getName()) {
            $io->error(sprintf('"%s" missing name', $waypoint->getName()));
            ++$errorCount;
            $this->entityManager->remove($waypoint);
        }

        if ('undefined' === $waypoint->getName()) {
            $io->error(sprintf('"%s" name', $waypoint->getName()));
            ++$errorCount;
            $this->entityManager->remove($waypoint);
        }

        $cleanName = $this->wayPointHelper->cleanName((string) $waypoint->getName());

        if ($waypoint->getName() !== $cleanName) {
            $io->warning(
                sprintf('"%s" dirty title "%s" clean title', $waypoint->getName(), $cleanName)
            );
            ++$warningCount;
            $waypoint->setName($cleanName);
            $this->entityManager->persist($waypoint);
        }

        return [$errorCount, $warningCount];
    }
}
