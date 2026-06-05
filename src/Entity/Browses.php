<?php declare(strict_types=1);

namespace CrawlersOptimizer\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Omeka\Entity\AbstractEntity;

/**
 * A table with the name `crawlers_optimizer_browse` may create an issue in Doctrine 2, so "crawlers_optimizer_browse"
 * is used to avoid quoting all queries.
 *
 * @Entity
 * @Table(
 *     name="`crawlers_optimizer_browse`"
 * )
 */
class Browses extends AbstractEntity
{
    /**
     * @var int
     *
     * @Id
     * @Column(
     *     type="integer"
     * )
     * @GeneratedValue
     */
    protected $id;

    /**
     * @var string
     *
     * @Name
     * @Column(
     *     length=50,
     *     unique=true
     * )
     */
    protected $name;

    /**
     * @var string
     *
     * @Label
     * @Column(
     *     length=125,
     *     unique=true
     * )
     */
    protected $label;

    /**
     * @var int
     *
     * @Active
     * @Column(
     *     type="integer"
     * )
     */
    protected $active;

    /**
     * @var string
     *
     * @Type
     * @Column(
     *     length=50
     * )
     */
    protected $type;

    /**
     * @var string
     *
     * @Content
     * @Column(
     * )
     */
    protected $content;


    public function __construct()
    {
    }

    public function getId()
    {
        return $this->id;
    }

    public function setName($name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setLabel($label): self
    {
        $this->label = $label;
        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setActive($active): self
    {
        $this->active = (bool) $active;
        return $this;
    }

    public function getActive(): bool
    {
        return (bool) $this->active;
    }

    public function setType($type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setContent($content): self
    {
        if(!empty($content)){
            $this->content = json_encode($content);
        }else{
            $this->content = Null;
        }
        return $this;
    }

    public function getContent(): ?array
    {
        if(!empty($rc = $this->content)){
            return json_decode($rc, True);
        }
        return [];
    }

}
