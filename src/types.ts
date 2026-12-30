export type NodeKind = "field" | "component";

export interface TreeNode {
  kind: NodeKind;
  id?: number | string;
  slug?: string;
  type: string;
  title: string;
  description?: string;
  sort_order?: number;
  settings?: Record<string, unknown>;
  fields?: TreeNode[];
  children?: TreeNode[];
  placeholder?: string;
  options?: Record<string, string> | string;
  required?: boolean;
  width?: string;
  [key: string]: unknown;
}

export interface SectionRecord {
  id: number;
  slug: string;
  type: string;
  title: string;
  description?: string;
  context: string;
  screen: string;
  is_active?: number | boolean;
  fields?: TreeNode[];
  components?: TreeNode[];
  nodes?: TreeNode[];
}

export interface FieldRecord {
  id: number;
  slug: string;
  type: string;
  title: string;
  description?: string;
  context?: string;
  settings?: Record<string, unknown>;
}

export interface TypeRecord {
  id?: string | number;
  type: string;
  name: string;
  description?: string;
  class_name?: string;
  supports?: string[];
  category?: string;
}
