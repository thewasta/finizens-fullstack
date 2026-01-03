<?php
declare(strict_types=1);

namespace App\Console;

use App\App\Portfolio\Domain\Model\Allocation;
use App\App\Portfolio\Domain\Model\Portfolio;
use App\App\Portfolio\Domain\Repository\PortfolioRepository;
use App\App\Portfolio\Domain\ValueObject\AllocationId;
use App\App\Portfolio\Domain\ValueObject\AllocationShares;
use App\App\Portfolio\Domain\ValueObject\PortfolioId;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:seed')]
final class SeedDatabaseCommand extends Command
{
    public function __construct(
        private Connection $connection,
        private PortfolioRepository $portfolioRepository
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('<info>Seeding database...</info>');

        $this->connection->executeStatement('DELETE FROM orders');
        $this->connection->executeStatement('DELETE FROM portfolio_allocations');
        $this->connection->executeStatement('DELETE FROM portfolios');

        $allocations = [
            Allocation::create(AllocationId::from(1), AllocationShares::from(10)),
            Allocation::create(AllocationId::from(2), AllocationShares::from(5)),
            Allocation::create(AllocationId::from(3), AllocationShares::from(15)),
        ];

        $portfolio = Portfolio::create(PortfolioId::from(1), $allocations);

        $this->portfolioRepository->save($portfolio);

        $output->writeln('<info>✓ Portfolio created with ID 1</info>');
        $output->writeln('<info>✓ Allocation 1: 10 shares</info>');
        $output->writeln('<info>✓ Allocation 2: 5 shares</info>');
        $output->writeln('<info>✓ Allocation 3: 15 shares</info>');
        $output->writeln('<info>Done!</info>');

        return Command::SUCCESS;
    }
}
