<?php
namespace App;

use Graphp\Graph\Graph;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\TreePhase;
use App\BaseState;
use App\ActiveGraph;
use App\Traversal;

class UI {

    private $cM = [
//		[ 'sc' => null, 'fl' => "white"  , 'ft' => "black" ],
        ['sc' => 'oranges9', 'fl' => '1', 'ft' => "black"],
        ['sc' => 'oranges9', 'fl' => '2', 'ft' => "black"],
        ['sc' => 'oranges9', 'fl' => '3', 'ft' => "black"],
        ['sc' => 'oranges9', 'fl' => '4', 'ft' => "black"],
        ['sc' => 'oranges9', 'fl' => '5', 'ft' => "black"],
        ['sc' => 'oranges9', 'fl' => '6', 'ft' => "black"],
        ['sc' => 'oranges9', 'fl' => '7', 'ft' => "white"],
        ['sc' => 'oranges9', 'fl' => '8', 'ft' => "white"],
        ['sc' => 'oranges9', 'fl' => '9', 'ft' => "white"]
    ];
    public Graph $graph;

    public function __construct(
            private TreePhase $treePhase,
            private ActiveGraph $activeGraph,
            private BaseState $baseState,
    ) {
        
    }

    /**
     * Main entry: compute nC-ciles (colorCode) for the active graph,
     * using tie-handling (half-weight before) and floating-point safe scale.
     */
    public function setColorCode() {
        $nC = count($this->cM);
        $V = &$this->activeGraph->nodes;

        // Step 1: extract weights (timeExclusive)
        $weights = $this->extractWeights($V);
        $totalWeight = array_sum($weights);

        // Step 2: compute robust scale with phantom weight epsilon
        $scale = $this->computeScale($totalWeight, $nC);

        // Step 3: group nodes by weight to handle ties
        $groups = $this->groupNodesByWeight($weights);

        // Step 4: compute CW_i with half-weight before and assign nC-ciles
        $this->assignNCcilesWithTies($V, $groups, $scale, $nC);
    }

    /**
     * Extract weights from nodes.
     */
    private function extractWeights(array $V): array {
        $weights = [];
        foreach ($V as $nodeId => $node) {
            $weights[$nodeId] = $node['attributes']['timeExclusive'];
        }
        return $weights;
    }

    /**
     * Compute safe scale using phantom weight epsilon.
     */
    private function computeScale(float $totalWeight, int $nC): float {
        $epsilonFP = PHP_FLOAT_EPSILON * $totalWeight;
        $epsilon = max($epsilonFP, 0.01);  // minimal phantom weight
        return $nC / ($totalWeight + $epsilon);
    }

    /**
     * Group nodes by weight (weight => array of nodeIDs).
     */
    private function groupNodesByWeight(array $weights): array {
        $groups = [];
        foreach ($weights as $nodeId => $w) {
            $groups[$w][] = $nodeId;
        }
        ksort($groups, SORT_NUMERIC); // ascending order of weights
        return $groups;
    }

    /**
     * Compute cumulative weights using half-weight before for ties,
     * then assign nC-ciles (colorCode) to nodes.
     */
    private function assignNCcilesWithTies(array &$V, array $groups, float $scale, int $nC): void {
        $cumulative = 0.0;

        foreach ($groups as $weight => $nodeIDs) {
            $nb = count($nodeIDs);
            // CW_i = sum of previous weights + half of this group
            $CW_i = $cumulative + 0.5 * $weight * $nb;

            // Compute nC-cile index
            $index = (int) floor($CW_i * $scale);

            // Assign same index to all nodes in this tied group
            foreach ($nodeIDs as $nodeId) {
                $V[$nodeId]['attributes']['colorCode'] = $index;
            }

            // Update cumulative sum for next group
            $cumulative += $weight * $nb;
        }
    }
}